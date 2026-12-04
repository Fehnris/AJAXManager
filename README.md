# AJAXManager

AJAXManager is currently in development.  The goal of this project is to design an all in one solution, both client side (Javascript) and server side (PHP) libraries, that give a web developer a fast and easy way to add AJAX functionality to a web project.  The goal of these libraries is to manage and hide the developer from all the intricacies of implementing AJAX by managing all the client/server communication and offer the developer, APIs on both client and server side that can be used to send/receive data.

### Libraries (Brief Description)

AJAXManager repository contains 2 libraries namely AJAXManagerClient and AJAXManagerServer. AJAXManagerClient provides all neccessary client side AJAX functionality (written in JAVASCRIPT). AJAXManagerServer library acts as the receiving end of AJAXManagerClient and provides the server side of AJAX functionality.

### Features

#### 1\. Built in communication security.

AJAXManager implements communication security by the use of key identification.  AJAX transactions between client and server use a random key for every transaction.  This random key is unique based on several variables including visitors IP Address/Client details, SessionID and more.  While some of these details are not always available it does offer a way to determine the consistency of a visitor by checking for a change or absence of information during each transaction.  Because each key is based on visitor information the key used should match the visitor information.  If there is a missmatch it can be determined that the request is non-legitimate.  These random keys are a one time use.  With every new successful AJAX transaction between client and server, a new key is supplied for use on the next transaction.  While not 100% secure this feature does provide server side resources a good amount of protection from non-web application requests.

### Documentation

1. AJAXManagerClient - (Documentation not yet written)
2. AJAXManagerServer - (Documentation not yet written)

### Compatibility with other Repositories

AJAXManager is being developed along side several repositories all designed to complement and work seemlessly together.

#### AJAXWebComponents

AJAXWebComponents is currently in development.  The goal of this project is to design a set of website components that add functionality to existing HTML DOM elements with less code by creating reusable javascript objects that handle extra functionality internally.  An example of extra functions that this project aims to provide could be auto complete on input text fields with dynamically loadable data possibly through AJAX when the text field has a value entered into it.  Individual components will be designed as single objects that can be included as and when needed in a web project.

### Error handling

Asynchronous applications have a lot of different things going on under the hood.  Designing a system that handles all aspects
of a SPA (Single Page Application) including front end (A web page running in the browser), back end (API/Database on the 
server), dealing with requesting data and waiting for a response (using XMLHttpRquest in this learning project) and handling the response on the back end, and handling whether a resource is even available.  Also handling authorisation to the API, Database, and DATA, makes for a fairly complex and layered system where errors can happen at different points of the whole systems operation.  Trying to create a system that is robust to problems and easy to troubleshoot and track down where a system like this is failing can be challenging.  This project has been a learning experience also with this aspect and efforts have been made to include features of error detection, handling and reporting for the various layers of the system.

#### Error handling system

The error handling system has been broken down into 3 key layers, Application, Network, API/Database.  In the event of an error
It can be possible to track down which layer of the asynchronous transaction the error occurred and what happened.  Below is a list of possible error codes (or successes) for the system during operation.

1. Application - (1.xxx.xxx. class errors)

    possible class 1.xxx.xxx - textbox.js (or other component) <> client.js
    1. (incorrect references to API linked to textbox/component)
    2. (invalid DATA passed back to textbox.js)

    ##### Codes
    1.200.200 - application received valid response and DATA (Success)
    1.200.404 - application received valid response but no DATA (Soft Success - everything worked but query result empty)

    1.200.500 - application received invalid response - API likely giving invalid response, check for errors
    1.404.000 - application can't find API resource - application misconfiguration

2. Network - (2.xxx.xxx. class errors)

    possible class 2.xxx.xxx - client.js <> server.php
    1. (http errors for page not found, internal server error for page, unable to reach server, forbidden requests for files)
	2. (if page success - response returned isn't valid or as expected)
    3. (token problems - client not sending expected authorisation details leading to access denied to API)

    ##### Codes
    2.200.200 - request complete and response valid (Success)

    2.200.401 - request complete but authorisation details do not match requesting source
    2.200.403 - request complete but authorisation details missing
    2.200.500 - request complete but response not valid
    2.404.000 - page not found
    2.500.000 - internal server error with API PHP End Point
    2.403.000 - API PHP End Point forbidden (web server config for API access)

3. API/Database - (3.xxx.xxx. class errors)

    possible class 3.xxx.xxx - server.php <> database
	1. (authentication failure for database credentials, problem with query)

    ##### Codes
    3.200.200 - resource granted and query successful (Success)

    3.200.403 - resource granted but query not authorised
    3.200.500 - resource granted but query invalid
    3.500.000 - resource configuration problem - similar to 2.500.000 but API PHP End Point show errors enabled
