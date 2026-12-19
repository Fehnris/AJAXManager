class AJAXManagerClient {
	
	// AJAXManagerClient
	// Author: Tristan J Tyler

	// Summary:
	// =========
	// Part of the AJAXManager framework, this class is used to manage the communication between the 
	// client and the API.

	// Description:
	// ============
	// AJAXManagerClient is a class that manages the communication between the browser and the API.
	// It handles the queuing of requests, the sending of requests, and the processing of responses.
	// It also handles the authorisation of the browser with the API.
	
	// Constructor method, initialises the class and sets up the queue and the authorisation token
	constructor() {
		this.k = "";
		this.kLock = false;
  		this.queue  = [];
  		this.offset = 0;
		this.initialiseSuccessStates();
		//this.AJAXObjectRef = {};
		this.initialiseStackTrace();
	}

	// method to initialise the stack trace messages, this is used to provide more information
	// about the response from the API
	initialiseStackTrace() {
		this.stackTrace = [];
		this.stackTrace[0] = [];
		this.stackTrace[1] = [];
		this.stackTrace[2] = [];
		this.stackTrace[0][0] = "1.200.200 - application received valid response and DATA (Success)";
		this.stackTrace[0][1] = "1.200.404 - application received valid response but no DATA (Soft Success - everything worked but query result empty)";
		this.stackTrace[0][2] = "1.200.500 - application received invalid response - API likely giving invalid response, check for errors";
		this.stackTrace[0][3] = "1.404.000 - application can't find API resource - application misconfiguration";
		this.stackTrace[1][0] = "2.200.200 - request complete and response valid (Success)";
		this.stackTrace[1][1] = "2.200.401 - request complete but authorisation details do not match requesting source";
		this.stackTrace[1][2] = "2.200.403 - request complete but authorisation details missing";
		this.stackTrace[1][3] = "2.200.500 - request complete but response not valid";
		this.stackTrace[1][4] = "2.404.000 - API not found";
		this.stackTrace[1][5] = "2.500.000 - internal server error with API PHP End Point";
		this.stackTrace[1][6] = "2.403.000 - API PHP End Point forbidden (web server config for API access)";
		this.stackTrace[1][7] = "2.401.000 - API PHP End Point unauthorised (web server config for API access)";
		this.stackTrace[1][8] = "2.999.000 - A network error occurred or the request timed out";
		this.stackTrace[2][0] = "3.200.200 - resource granted and query successful (Success)";
		this.stackTrace[2][1] = "3.200.403 - resource granted but query not authorised";
		this.stackTrace[2][2] = "3.200.500 - resource granted but query invalid";
		this.stackTrace[2][3] = "3.500.000 - resource configuration problem - similar to 2.500.000 but API PHP End Point show errors enabled";
		this.stackTrace[2][4] = "3.500.999 - Database authorisation failed";
		this.stackTrace[2][5] = "3.500.999 - resource not granted";
	}

	// method to get the stack trace messages for a given code, this is used to provide more information
	// about the response from the API, it uses the 3 digit code returned with a request.  Each digit represents
	// a different level of the response, the first digit is the APPLICATION level, the second digit is the
	// NETWORK level and the third digit is the API/DATABASE level.  Each digit can be 0-9 and each combination
	// of digits has a specific meaning.
	getStackTraceMessages(code) {
		let indexes = code.split('');
		let messages = [];
		for(let i = 0; i < indexes.length; i++) {
			if(parseInt(indexes[i]) < 9) {
				messages.push(this.stackTrace[i][parseInt(indexes[i])]);
			}
		}
		return messages;
	}

	initialiseSuccessStates() {
		this.successStates = ["000", "100"];
	}

	isFailure(code) {
		return !this.successStates.includes(code);
	}

	// method to authorise the browser with the API, this is used to ensure that the browser has the correct
	// authorisation to access the API
	Authorise(AJAXAuthURL, code) {
		if(code !== '000') {
			return;
		}
		//alert(AJAXAuthURL + authObj);
		//document.cookie = authObj["CN"] + "=" + authObj["CV"] + ";path=/";
		this.sendAuth(AJAXAuthURL);
	}

	// method to send the authorisation request to the API, this is used to ensure that the browser has the correct
	// authorisation to access the API
	sendAuth(url) {
		//alert("In sendAuth");
		const self = this;
		const xmlhttpInit = new XMLHttpRequest();
		xmlhttpInit.addEventListener("error", function() {});
		xmlhttpInit.onreadystatechange = function() {
			//alert("authorise status " + this.responseText);
			if (this.readyState == 4 && this.status == 200) {
				const token = xmlhttpInit.getResponseHeader("X-Auth-Token");
				let code = xmlhttpInit.getResponseHeader("Status-Code");
				let AJAX = self.validateResponse(this.responseText, code);
				//alert(token);
				self.k = token;
			}
		};
		xmlhttpInit.open("POST", url, true);
		xmlhttpInit.send();
	}

	// AJAX request pipe methods
	// main public method that AJAXWebComponents will call to send a request to the API
	addToQueue(searchParams, callback, callbackObj) {
		let self = this;
		let tID = Math.floor(Math.random() * 65535);
		self.enqueue(tID);
		self.kLockCheckAPI(tID, { 'function' : callback, 'object' : callbackObj }, searchParams, 0, self);
	}
	
	// private method that checks if the API is currently processing a request, if not it will send the
	// request, if it is it will wait and check again in 100ms
	kLockCheckAPI(tID, callback, searchParams, counter, self) {
		if(self.kLock == false && tID == self.peek()) {
			self.kLock = true;
			self.fetchDataAPI(tID, callback, searchParams, self);							   
		}
		else { setTimeout(function() { self.kLockCheckAPI(tID, callback, searchParams, (counter + 1), self) }, 100); }
	}

	// queue methods
	getLength(){
    	return (this.queue.length - this.offset);
	}

	isEmpty(){
    	return (this.queue.length == 0);
	}

	// pushes the current request onto the queue, this enqueues a request to be processed when 
	// the queue is free from uncomplete requests, this is used to ensure that requests are processed
	// in the order they were received
	enqueue(item){
    	this.queue.push(item);
	}

	// removes the current request from the queue, this is called to remove the current completed request
	// to free up the queue for the next request, this is used to ensure that requests are processed
	// in the order they were received
	dequeue(){
    	if (this.queue.length == 0) return undefined;
		let item = this.queue[this.offset];
    	if (++ this.offset * 2 >= this.queue.length){
			this.queue  = this.queue.slice(this.offset);
			this.offset = 0;
    	}
    	return item;
	}

	// returns the next request on the request queue to determine the next request to process, 
	// this is used to ensure that requests are processed in the order they were received
  	peek(){
    	return (this.queue.length > 0 ? this.queue[this.offset] : undefined);
  	}

	// main method that sends a request to the API, this is called when there is no active requests
	// and the queue is unlocked to process a new request, this is used to ensure that requests are processed
	// in the order they were received
	fetchDataAPI(tID, callback, searchParams, self) {
		let str = "";
		if (searchParams["QUERY"].length > 0) {
			if(searchParams["METHOD"] == "GET") {
				str = "q=" + encodeURIComponent(searchParams["QUERY"]);
			}

			if(searchParams["METHOD"] == "POST") {
				const fields = new URLSearchParams( { q : searchParams["QUERY"] } );
				str = fields.toString();
			}
			/*else {
				callback["function"].call(callback["object"], "Invalid Search Criteria", true, searchParams["QUERY"]); //return { 'data' : "", 'error' : "Could not contact Server" }
				if(self.peek() == tID) { var item = self.dequeue(); }
				self.kLock = false;
				return;
			}*/
			// testing
		}
		const xmlhttp = new XMLHttpRequest();
		xmlhttp.addEventListener("error", function() {
			let AJAX = self.constructReturnObject();
			AJAX.CODE = self.getStackTraceMessages("285");
			AJAX.ERRORS = self.isFailure("285");
			callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : "", 'error' : "Could not contact Server" }
			self.k = "";
			if(self.peek() == tID) { let item = self.dequeue(); }
			self.kLock = false;
		});
		xmlhttp.addEventListener("timeout", function() {
			let AJAX = self.constructReturnObject();
			AJAX.CODE = self.getStackTraceMessages("285");
			AJAX.ERRORS = self.isFailure("285");
			callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : "", 'error' : "Could not contact Server" }
			self.k = "";
			if(self.peek() == tID) { let item = self.dequeue(); }
			self.kLock = false;
		});
		xmlhttp.onreadystatechange = function() {
			if (this.readyState == 4) {
				if(this.status == 200) {
					let token = this.getResponseHeader("X-Auth-Token");
					let code = this.getResponseHeader("Status-Code");
					let AJAX = self.validateResponse(this.responseText, code);
					//let TOKEN = AJAX.TOKEN;
					//delete AJAX.TOKEN;
					if(self.peek() == tID) { let item = self.dequeue(); }
					self.kLock = false;
					if(token !== "") {
						self.k = token;
					}
					else {
						self.k = "";
					}
					callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : "", 'error' : AJAX.query }
				}
				else if(this.status == 401) {
					let AJAX = self.constructReturnObject();
					AJAX.CODE = self.getStackTraceMessages("275");
					AJAX.ERRORS = self.isFailure("275");
					//delete AJAX.TOKEN;
					callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : AJAX.query, 'error' : "" }
					self.k = "";
					if(self.peek() == tID) { let item = self.dequeue(); }
					self.kLock = false;
				}
				else if(this.status == 403) {
					let AJAX = self.constructReturnObject();
					AJAX.CODE = self.getStackTraceMessages("265");
					AJAX.ERRORS = self.isFailure("265");
					//delete AJAX.TOKEN;
					callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : AJAX.query, 'error' : "" }
					self.k = "";
					if(self.peek() == tID) { let item = self.dequeue(); }
					self.kLock = false;
				}
				else if(this.status == 404) {
					let AJAX = self.constructReturnObject();
					AJAX.CODE = self.getStackTraceMessages("245");
					AJAX.ERRORS = self.isFailure("245");
					//delete AJAX.TOKEN;
					callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : AJAX.query, 'error' : "" }
					self.k = "";
					if(self.peek() == tID) {let item = self.dequeue(); }
					self.kLock = false;
				}
				else if(this.status == 500) {
					let AJAX = self.constructReturnObject();
					AJAX.CODE = self.getStackTraceMessages("259");
					AJAX.ERRORS = self.isFailure("259");
					//delete AJAX.TOKEN;
					callback["function"].call(callback["object"], AJAX, searchParams["QUERY"]); //return { 'data' : AJAX.query, 'error' : "" }
					self.k = "";
					if(self.peek() == tID) {let item = self.dequeue(); }
					self.kLock = false;
				}
			}
		};
		//alert(this.k);
		if(searchParams["METHOD"] == "GET") {
			xmlhttp.open("GET", searchParams["URL"] + "?" + str, true);
			xmlhttp.setRequestHeader("X-Auth-Token", this.k);
			xmlhttp.send();
		}
		else if(searchParams["METHOD"] == "POST") {
			xmlhttp.open("POST", searchParams["URL"], true);
			xmlhttp.setRequestHeader("Content-type","application/x-www-form-urlencoded");
			xmlhttp.setRequestHeader("X-Auth-Token", this.k);
			xmlhttp.send(str);
		}
	}

	validateResponse(json, code) {
		let response = this.constructReturnObject();
		let a;
		//if(json !== null) {
			try {
				a = JSON.parse(json);
				if(a && typeof a === 'object' && a.constructor === Object) {
					let isValidReturn = this.validateReturnObject(a);
					if(isValidReturn) {
						response.CODE = this.getStackTraceMessages(code);
						response.ERRORS = this.isFailure(code);
						response.DATA.TYPE = a.DATA.TYPE;
						response.DATA.VALUE = a.DATA.VALUE;
						response.TOKEN = a.TOKEN;
					}
					else {
						response.CODE = this.getStackTraceMessages("233");
						response.ERRORS = this.isFailure("233");
					}
				}
				else {
					response.CODE = this.getStackTraceMessages("233");
					response.ERRORS = this.isFailure("233");
				}
			} catch (e) {
				response.CODE = this.getStackTraceMessages("233");
				response.ERRORS = this.isFailure("233");
			}
		//}
		return response;
	}

	// method that validates the response from the API, this is used to ensure that the response
	// is valid and contains the expected data
	validateReturnObject(returnObj) {
		if(returnObj.CODE == undefined) {
			//alert("ERROR");
			return false;
		}
		/*if(returnObj.ERRORS == undefined) {
			//alert("ERRORS");
			return false;
		}*/
		if(returnObj.DATA.TYPE == undefined || returnObj.DATA.VALUE == undefined) {
			//alert("DATA");
			return false;
		}
		if(returnObj.TOKEN == undefined) {
			//alert("TOKEN");
			return false;
		}
		return true;
	}
	
	// method to declare an object to compare the response from the API to, this is used to ensure that the
	// response contains the expected data
	constructReturnObject() {
		let returnObj = { 'CODE' : "",
						  'ERRORS' : false,
						  'DATA' : { 'TYPE' : null, 'VALUE' : "NULL" },
						  'TOKEN' : ""
						}
		return returnObj;
	}

	isAlphaNumeric(str) {
		let code, i, len;
		for (i = 0, len = str.length; i < len; i++) {
			code = str.charCodeAt(i);
			if (!(code > 31 && code < 33) && 
				!(code > 38 && code < 42) && 
				!(code > 44 && code < 47) && 
				!(code > 47 && code < 58) && 
				!(code > 64 && code < 91) && 
				!(code > 96 && code < 123)) { 
				return false;
			}
		}
		return true;
	}
	
}