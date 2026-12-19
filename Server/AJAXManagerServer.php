<?php

//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

class AJAXManagerServer {
	
	private $DB_Credentials;
	private $DB_Error;
	private $dbTableName;
	private $whereClause;
	private $sessionField;
	private $pageField;
	private $APIField;
	private $tokenField;
	private $tokenHashField;
	private $initialisationTokenField;
	private $authorisationTokenField;
	private $dateCreatedField;
	private $pageDBIDField;
	private $APIDBIDField;
	private $ISKPagesDBIDField;
	private $expiryDateTimeField;
	private $idFieldName;
	private $visitorDetailsField;
	private $ISKStoreName;
	private $ASKStoreName;
	private $ISKField;
	private $ASKField;
	private $initCookieNameField;
	private $APIID;
	private $ERROBJ;
	private $ERRORS;
	private $af;
	private $av;
	private $stackTrace;
	private $returnCode;
	
	// Class constructor.
	public function __construct($DB_HOST, $DB_USER, $DB_PASSWORD,
								$DB_NAME, $DB_TABLE_NAME,
								$PAGE_NAME) {
		
		$this->initialiseStackTrace();
		$this->DB_Credentials = array($DB_HOST, $DB_USER, $DB_PASSWORD, $DB_NAME);
		$this->dbTableName = $DB_TABLE_NAME;
		$this->idFieldName = "id";
		$this->af = "FIELD";
		$this->av = "VALUE";
		$this->authorisationTokenField = array($this->af=>"Authorisation_Token", $this->av=>"");
		$this->dateCreatedField = array($this->af=>"Date_Created", $this->av=>"");
		$this->expiryDateTimeField = array($this->af=>"Expiry_Date_Time", $this->av=>"");
		$this->initialisationTokenField = array($this->af=>"Initialisation_Token", $this->av=>"");
		$this->visitorDetailsField = array($this->af=>"Visitor_Details", $this->av=>"");
		$this->sessionField = array($this->af=>"Session_ID", $this->av=>session_id());
		$this->pageField = array($this->af=>"Page_Name", $this->av=>"");
		$this->APIField = array($this->af=>"Page_Name", $this->av=>"");
		$this->pageDBIDField = array($this->af=>"Page_ID", $this->av=>0);
		$this->APIDBIDField = array($this->af=>"API_ID", $this->av=>0);
		$this->ISKPagesDBIDField = array($this->af=>"ISK_ID", $this->av=>0);
		$this->ISKField = array($this->af=>"ISK_Value", $this->av=>"");
		$this->ASKField = array($this->af=>"ASK_Value", $this->av=>"");
		$this->initCookieNameField = array($this->af=>"Init_Cookie_Name", $this->av=>"");
		//$this->ERROBJ = array();
		$this->returnCode = "";
		$this->ERRORS = false;
		$this->ISKStoreName = "AMSIS";
		$this->ASKStoreName = "AMSAS";
		$this->initialise_ISK_Store();
		$this->initialise_ASK_Store();
		
	}
	
	// Intialise error message stack.
	private function initialiseStackTrace() {
		$this->stackTrace = array();
		$this->stackTrace[0] = array();
		$this->stackTrace[1] = array();
		$this->stackTrace[2] = array();
		$this->stackTrace[0][0] = "1.200.200 - application received valid response and DATA (Success)";
		$this->stackTrace[0][1] = "1.200.404 - application received valid response but no DATA (Soft Success - everything worked but query result empty)";
		$this->stackTrace[0][2] = "1.200.500 - application received invalid response - API likely giving invalid response, check for errors";
		$this->stackTrace[0][3] = "1.404.000 - application can't find API resource - application misconfiguration";
		$this->stackTrace[1][0] = "2.200.200 - request complete and response valid (Success)";
		$this->stackTrace[1][1] = "2.200.401 - request complete but authorisation details do not match requesting source";
		$this->stackTrace[1][2] = "2.200.403 - request complete but authorisation details missing";
		$this->stackTrace[1][3] = "2.200.500 - request complete but response not valid";
		$this->stackTrace[1][4] = "2.404.000 - API not found";
		$this->stackTrace[1][5] = "2.500.000 - internal server error with API PHP End Point";
		$this->stackTrace[1][6] = "2.403.000 - API PHP End Point forbidden (web server config for API access)";
		$this->stackTrace[1][7] = "2.401.000 - API PHP End Point unauthorised (web server config for API access)";
		$this->stackTrace[1][8] = "2.999.000 - A network error occurred or the request timed out";
		$this->stackTrace[2][0] = "3.200.200 - resource granted and query successful (Success)";
		$this->stackTrace[2][1] = "3.200.403 - resource granted but query not authorised";
		$this->stackTrace[2][2] = "3.200.500 - resource granted but query invalid";
		$this->stackTrace[2][3] = "3.500.000 - resource configuration problem - similar to 2.500.000 but API PHP End Point show errors enabled";
		$this->stackTrace[2][4] = "3.500.999 - Database authorisation failed";
		$this->stackTrace[2][5] = "3.500.999 - resource not granted";
	}
	
	// #########################################################################
	// ########## Initialisation methods section ###############################

	// Public method to register a page being served to a visitor and to create
	// an Initialisation token for the visitor.  The visitor page can then 
	// create a hand shake back to the web host so that the web host can 
	// complete the registration of the visitor/page/ISK (public method Authorise()).
	public function Initialise(string $pageName) {
		
		$this->pageField[$this->av] = $pageName;
		// Get the id of the page being served to the visitor from the supplied page name.
		$pageObj = $this->get_Page_DBID($pageName);

		if(isset($pageObj['error'])) {
			//$this->set_Init_Cookies('X-Init-Token', $this->ISKField[$this->av]);
			//$this->set_headers('X-Init-Token', $this->ISKField[$this->av], "332");
			return "'332a'";
		}

		// Set variable to store Page database record id.
		$this->pageDBIDField[$this->av] = $pageObj['result'][0]['id'];

		// Create Initialisation Token and Token Properties to be
		// stored in the session.
		$ISKObj = $this->initialise_ISK();
		$this->ISKField[$this->av] = $ISKObj['ISK'];
		$ISKProperties = $ISKObj['ISKProperties'];
		
		// Create new database record for Initialisation
		$ISKResult = $this->create_ISK_Record();
		if(isset($ISKResult['error'])) {
			//$this->set_headers('X-Init-Token', $this->ISKField[$this->av], "332");
			//$this->set_Init_Cookies('X-Init-Token', $this->ISKField[$this->av]);
			return "'332b'";
		}

		// Set variable to store new database record id of created ISK record.
		// Store the new ISK and properties in the session ISK store.
		// Set headers to send the new ISK and status code to the visitor.
		$ISKProperties[$this->ISKPagesDBIDField[$this->af]] = $ISKResult['result'];
		
		$_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]] = $ISKProperties;
		//$this->set_headers('X-Init-Token', $this->ISKField[$this->av], "000");
		
		$this->set_Init_Cookies('X-Init-Token', $this->ISKField[$this->av], "000");
		return "'000'";
	}

	// private method to create a new Initialisation Token and Token Properties
	// associated with the Initialisation Token so properties can be verified
	// against new properties sent in future asynchronous transactions.
	private function initialise_ISK() : array {

		//$ISKString = "";
		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars();
		$this->initialisationTokenField[$this->av] = $this->get_Random_Token();
		$this->dateCreatedField[$this->av] = $this->get_Index_Date();
		$this->expiryDateTimeField[$this->av] = $this->get_Index_Date();
		//$this->initCookieNameField[$this->av] = base64_encode($this->sessionField[$this->av].
															  //$this->initialisationTokenField[$this->av]);

		$ISKProperties = array($this->sessionField[$this->af]=>$this->sessionField[$this->av],
							$this->visitorDetailsField[$this->af]=>$this->visitorDetailsField[$this->av],
							$this->pageField[$this->af]=>$this->pageField[$this->av],
							$this->initialisationTokenField[$this->af]=>$this->initialisationTokenField[$this->av],
							$this->dateCreatedField[$this->af]=>$this->dateCreatedField[$this->av],
							$this->pageDBIDField[$this->af]=>$this->pageDBIDField[$this->av],
							$this->expiryDateTimeField[$this->af]=>$this->expiryDateTimeField[$this->av]);
							//$this->initCookieNameField[$this->af]=>$this->initCookieNameField[$this->av]);
		
		/*foreach ($ISKProperties as $key => $value) {
    		$ISKString .= $value.":";
		}*/
		
		$ISK = bin2hex(random_bytes(32));
		//$ISK = bin2hex($ISKString);
		return array("ISK"=>$ISK, "ISKProperties"=>$ISKProperties);

	}

	// Initialise the session variable to store the Initialisation Tokens and
	// corresponding Token Properties.  If the variable isn't already created
	// it creates it.
	private function initialise_ISK_Store() {
		if(!isset($_SESSION[$this->ISKStoreName])) {
			$_SESSION[$this->ISKStoreName] = array();
		}
	}

	// private method to create a new database record for the new Initialisation
	// Token and a new page details being served to the current visitor.
	private function create_ISK_Record() : array {
		
		$params = array(0,
						$this->ISKField[$this->av],
						$this->pageDBIDField[$this->av],
						$this->dateCreatedField[$this->av],
						$this->expiryDateTimeField[$this->av],
						$this->sessionField[$this->av],
						$this->initialisationTokenField[$this->av],
						$this->visitorDetailsField[$this->av]);
		
		$binds = "isisssis";

		$sql = "INSERT INTO ISKPages (id, ".
									$this->ISKField[$this->af].", ".
									$this->pageDBIDField[$this->af].", ".
									$this->dateCreatedField[$this->af].", ".
									$this->expiryDateTimeField[$this->af].", ".
									$this->sessionField[$this->af].", ".
									$this->initialisationTokenField[$this->af].", ".
									$this->visitorDetailsField[$this->af].
									") VALUES (?,?,?,?,?,?,?,?)";

		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;
		
	}

	// ##################################################################################
	// ##################### Authorisation section methods ##############################
	// ## This section deals with receiving the second part of the initialisation #######
	// ## handshake where a served page to a visitor responds back to allow the   #######
	// ## completion of registering the visitor details with the Initialisation   #######
	// ## Token.                                                                  #######
	
	// Public method to accept a call back to this web host with the initialisation token
	// to complete the page/visitor/ISK registration.  Also create the first authorisation
	// token to be sent back to the visitor for use in future asynchronous transactions.
	public function Authorise() {
		
		$this->ISKField[$this->av] = $_COOKIE['X-Init-Token'] ?? "";
		$this->unset_Init_Cookies('X-Init-Token');
		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars();
		$ISKProperties = $_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]] ?? false;

		// Check if an ISK was sent in the header
		if(empty($this->ISKField[$this->av])) {
			
			// Set error code to show ISK missing
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "225");
			return $this->Response("");
		}
		
		// Check if the received ISK is currently stored in the session ISK store
		if($ISKProperties == false) {
			
			// Set error to show the received ISK was not found in the store.
			// It could be a fake ISK or the ISK might of expired.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}

		$this->pageField[$this->av] = $ISKProperties[$this->pageField[$this->af]];
		$this->initialisationTokenField[$this->av] = $ISKProperties[$this->initialisationTokenField[$this->af]];
		$this->ISKPagesDBIDField[$this->av] = $ISKProperties[$this->ISKPagesDBIDField[$this->af]];

		// Check if the session stored in the ISK store for the received ISK is
		// the same as the current session.  If they are not the same the session
		// has changed since ISK creation or the ISK is possibly stolen and
		// sent from a different visitor.
		if($ISKProperties[$this->sessionField[$this->af]] !== $this->sessionField[$this->av]) {
			
			// Set error to show the visitor is not valid
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}
			
		// Check if the visitor details (client, remote address, remote host) of
		// the current visitor match the visitor details stored in the session
		// ISK store for the received ISK.  If they don't match the visitor is
		// different to the one that created the ISK.
		if($ISKProperties[$this->visitorDetailsField[$this->af]] !== $this->visitorDetailsField[$this->av]) {
			
			// Set error to show the visitor is not valid
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}
						
		//**** Successful authentication ****
		
		// Create a new Authorisation Token to be supplied to the visitor to use on the
		// first asynchronous transaction.
		$ASKObj = $this->initialise_ASK();
		$this->ASKField[$this->av] = $ASKObj['ASK'];
		$ASKProperties = $ASKObj['ASKProperties'];

		// Create a new database Authorisation record.
		$ASKResult = $this->create_ASK_Record();
		if(isset($ASKResult['error'])) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "332");
			return $this->Response("");
			// Database problem set error and return
		}

		// Create a record in the session ASK store for the new ASK and properties.
		$_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] = $ASKProperties;
		
		// Set headers to send Authorisation token and status code.
		$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "000");
		return $this->Response("");

	}

	private function set_headers(string $authType, string $token, string $code) {
		$this->setCode($code);
		header($authType.": ".$token);
		header("Status-Code: ".$this->returnCode);
	}

	private function set_Init_Cookies(string $cookieTokenName, string $initToken, string $code) {
		$this->setCode($code);
		// Set Init Cookie
		setcookie($cookieTokenName, $initToken, [
    		'expires'  => time() + 3600, // Expires in 1 hour
    		'path'     => '/',           // Available across the entire domain
    		'secure'   => true,          // Only send over HTTPS (set to false for local HTTP testing)
    		'httponly' => true,          // Blocks JavaScript from accessing it via document.cookie
    		'samesite' => 'Lax'          // Protects against CSRF attacks
		]);
	}

	private function unset_Init_Cookies(string $cookieTokenName) {
		unset($_COOKIE[$cookieTokenName]);
		setcookie($cookieTokenName, '', [
			'expires'  => time() - 3600, // Expires in 1 hour
    		'path'     => '/',           // Available across the entire domain
    		'secure'   => true,          // Only send over HTTPS (set to false for local HTTP testing)
    		'httponly' => true,          // Blocks JavaScript from accessing it via document.cookie
    		'samesite' => 'Lax'          // Protects against CSRF attacks
		]);
	}

	private function initialise_ASK() : array {
		
		//$ASKString = "";
		$this->dateCreatedField[$this->av] = $this->get_Index_Date();
		$this->expiryDateTimeField[$this->av] = $this->get_Index_Date();
		$this->authorisationTokenField[$this->av] = $this->get_Random_Token();
		
		$ASKProperties = array($this->ISKField[$this->af]=>$this->ISKField[$this->av],
							$this->sessionField[$this->af]=>$this->sessionField[$this->av],
							$this->visitorDetailsField[$this->af]=>$this->visitorDetailsField[$this->av],
							$this->pageField[$this->af]=>$this->pageField[$this->av],
							$this->initialisationTokenField[$this->af]=>$this->initialisationTokenField[$this->av],
							$this->authorisationTokenField[$this->af]=>$this->authorisationTokenField[$this->av],
							$this->dateCreatedField[$this->af]=>$this->dateCreatedField[$this->av],
							$this->expiryDateTimeField[$this->af]=>$this->expiryDateTimeField[$this->av]);
		
		/*foreach ($ASKProperties as $value) {
    		$ASKString .= $value.":";
		}*/

		$ASK = bin2hex(random_bytes(32));
		//$ASK = bin2hex($ASKString);
		return array("ASK"=>$ASK, "ASKProperties"=>$ASKProperties);
	}

	private function initialise_ASK_Store() {
		if(!isset($_SESSION[$this->ASKStoreName])) {
			$_SESSION[$this->ASKStoreName] = array();
		}
		
	}

	private function create_ASK_Record() : array {
		
		$params = array(0,
						$this->ISKPagesDBIDField[$this->av],
						$this->ASKField[$this->av],
						$this->dateCreatedField[$this->av],
						$this->expiryDateTimeField[$this->av]);
		
		$binds = "iisss";
		
		$sql = "INSERT INTO ISKASKs (id, ".
									$this->ISKPagesDBIDField[$this->af].", ".
									$this->ASKField[$this->af].", ".
									$this->dateCreatedField[$this->af].", ".
									$this->expiryDateTimeField[$this->af].
									") Values (?,?,?,?,?)";

		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;

	}


	//
	public function Authenticate(string $APIName) {
		
		$authenticated = false;
		$newASK = "";
		$this->ASKField[$this->av] = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars();
		
		// Get the id for the API being accessed from the database record for the API.
		$APIObj = $this->get_API_DBID($APIName);
		
		if(isset($APIObj['error'])) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "332".$APIObj['error']);
			return $authenticated;
		}

		$this->APIDBIDField[$this->av] = $APIObj['result'][0]['id'];

		if(empty($this->ASKField[$this->av])) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "225bum".$this->ASKField[$this->av]);
			//No ASK received.
			return $authenticated;
		}
		
		$ASKProperties = $_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] ?? false;
		
		if($ASKProperties == false) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			//The sent ASK can't be found in the session store.  Either doesn't match sender or sender already used ASK.
			return $authenticated;
		}

		$this->ISKField[$this->av] = $ASKProperties[$this->ISKField[$this->af]];
		$ISKProperties = $_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]];
		$this->pageField[$this->av] = $ASKProperties[$this->pageField[$this->af]];
		$this->initialisationTokenField[$this->av] = $ISKProperties[$this->initialisationTokenField[$this->af]];
		$this->pageDBIDField[$this->av] = $ISKProperties[$this->pageDBIDField[$this->af]];
				
		//$ASKProperties = $_SESSION[$this->ASKStoreName][$ASK];
		// 12/08/2026 - update needed
		// check the ISKASKs table for a record that matches the ISK.  This
		// will confirm that the visitor and page sent match and that the
		// page request hasnt expired (determined from the datetime created
		// when the page was sent to the visitor).  Also check the ISK
		// against ISKPages to see if the request has authorisation to access
		// the API resource.  A new function needs creating for this.)
				
		//The ASK was found in the session store.
		if($ASKProperties[$this->sessionField[$this->af]] !== $this->sessionField[$this->av]) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			//The current sessionID does not match the sessionID used to create the ASK that was received.
			//ASK fake or stolen.
			return $authenticated;
		}
			
		//The Session ID associated with the creation of the sent ASK matches the current session ID.
		if($ASKProperties[$this->visitorDetailsField[$this->af]] !== $this->visitorDetailsField[$this->av]) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			//The requester of this sessions visitor details do not match the visitor details used
			//to create the ASK received.  The user sending the ASK isn't the same as the visitor
			//that created the ASK.
			return $authenticated;
		}
		
		$pagePermitted = $this->check_Page_API_Access();

		if(!$pagePermitted) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "221");
			//The ISK doesn't have permission to access the API resource.
			return $authenticated;
		}
							
		//The ISK has permission to access the API resource.
		//**** Successful authentication ****
		
		// Unset the received ASK from the session ASK store
		// to be disgarded as the ASK has been authenticated 
		// and used for this transaction.
		unset($_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]]);
		
		// Create a new ASK to be sent to the visitor for the
		// next asynchronous transaction.
		$ASKObj = $this->initialise_ASK();
		$this->ASKField[$this->av] = $ASKObj['ASK'];
		$newASKProperties = $ASKObj['ASKProperties'];
		
		// Create new database record for Ask
		$resultObj = $this->create_ASK_Record();

		if(isset($resultObj['error'])) {
			$this->setCode("234");
			//The database connection failed.
		}


		// Create a record in the session ASK store for the new ASK and properties.
		$_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] = $newASKProperties;

		$authenticated = true;
		//$this->setCode("000");
		//header('ASK: ' . $this->ASKField[$this->av]);
		$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "000");
		//$this->ASK = $newASK;
		return $authenticated;
	}

	public function Response($DATA_TO_SEND) : string {
		$returnObj = $this->construct_Return_Object();
		//$ERRORS = $this->ERRORS;
		$returnObj->CODE = $this->returnCode;
		//$returnObj->ERRORS = $ERRORS;
		$returnObj->DATA->TYPE = gettype($DATA_TO_SEND);
		$returnObj->DATA->VALUE = $DATA_TO_SEND;
		$returnObj->TOKEN = $this->ASKField[$this->av];
		return json_encode($returnObj);
	}

	public function setCode(string $CODE) {
		//$this->ERRORS = true;
		$this->returnCode = $CODE;
	}
	
	private function construct_Return_Object() {
		$returnObj = (object) array("CODE"=> "",
								    "DATA"=> (object) array("TYPE"=>"Null", "VALUE"=>null),
								    "TOKEN"=>"");
		return $returnObj;
	}
	
	public function Query(string $METHOD) : string {
		if($METHOD == "GET" OR $METHOD == "") {
			return $_REQUEST['q'];
		}
		elseif($METHOD == "POST") {
			return $_POST['q'];
		}
		return "";
	}
	
	private function sanitise_Return_Data($DATA) {
		if(gettype($DATA) == "object") {
			$DATA = json_encode($DATA);
		}
		return $DATA;
	}
	
	private function get_Index_Date() : string {
		$dObj = new dateTime();
		$newDateTime = $dObj->format("Y%m%d#H^i^s");
		return $newDateTime;
	}
	
	private function index_Date_To_MYSQL(string $indexDate) : string {
		$dateMYSQL = str_replace("^", ":", str_replace("#", " ", str_replace("%", "-", $indexDate)));
		return $dateMYSQL;
	}
	
	private function get_Random_Token() : int {
		return mt_rand(1000000, 2000000);
	}
	
	private function get_Visitor_Vars() {
		$visitorDetails = "";
		$visitorDetails .= (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : "No Details");
		$visitorDetails .= (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : "No Details");
		$visitorDetails .= (isset($_SERVER['REMOTE_HOST']) ? $_SERVER['REMOTE_HOST'] : "No Details");
		return $visitorDetails;
	}

	private function check_For_Auth_Record() {
		$id = 0;
		//$FIELDS_TO_INCLUDE = array("id");
		//$WHERE_CLAUSE = array();
		//$WHERE_CLAUSE[0] = $this->sessionField;
		//$WHERE_CLAUSE[1] = $this->visitorDetailsField;
		//$WHERE_CLAUSE[2] = $this->pageField;
		//$WHERE_CLAUSE[3] = $this->initialisationTokenField;
		//$WHERE_CLAUSE[4] = $this->dateCreatedField;
		//$query = $this->build_Select_Query("SELECT", $FIELDS_TO_INCLUDE, $WHERE_CLAUSE, null);
		//return $query;
		$dbObj = $this->create_DB_Link();
		if(!isset($dbObj['error'])) {
			$query = "SELECT id FROM ".$this->dbTableName." WHERE ".
						$this->sessionField[$this->af]." = ? AND ".
						$this->visitorDetailsField[$this->af]." = ? AND ".
						$this->pageField[$this->af]." = ? AND ".
						$this->initialisationTokenField[$this->af]." = ? AND ".
						$this->dateCreatedField[$this->af]." = ?";
			$stmt = $dbObj['dbLink']->prepare($query);
			$stmt->bind_param("sssis", $this->sessionField[$this->av], 
									   $this->visitorDetailsField[$this->av], 
									   $this->pageField[$this->av], 
									   $this->initialisationTokenField[$this->av], 
									   $this->dateCreatedField[$this->av]);
			$stmt->execute();
			$result = $stmt->get_result();
			$this->close_DB_Link($dbObj['dbLink']);
			$id = $result->fetch_assoc()['id'];
		}
		//return $total;
	}

	private function check_Page_API_Access() {
		
		$permissions = false;
		$params = array($this->pageDBIDField[$this->av],
						$this->APIDBIDField[$this->av]);
		$binds = "ii";
		$sql = "SELECT * FROM APIPageAuth WHERE ".
						$this->pageDBIDField[$this->af]." = ? AND ".
						$this->APIDBIDField[$this->af]." = ?";
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);

		if(isset($resultObj['result']) && count($resultObj['result']) == 1) {
			$permissions = true;
		}

		return $permissions;
	}

	private function get_Page_DBID(string $pageName) : array {
		
		$params = array($pageName);
		$binds = "s";
		$sql = "SELECT id FROM Pages WHERE Page_Name = ?";
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;
	}

	private function get_API_DBID(string $APIName) : array {
		
		$params = array($APIName);
		$binds = "s";
		$sql = "SELECT id FROM APIs WHERE API_Name = ?";
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;
	}

	private function get_Query_Type(string $sql) : array {
		
		$handlers = [
    		'INSERT'  => ['type' => 'property', 'name' => 'insert_id'],
    		'REPLACE' => ['type' => 'property', 'name' => 'insert_id'],
    		'UPDATE'  => ['type' => 'property', 'name' => 'affected_rows'],
    		'DELETE'  => ['type' => 'property', 'name' => 'affected_rows'],
    		'SELECT'  => ['type' => 'method',   'name' => 'get_result'],
    		'SHOW'    => ['type' => 'method',   'name' => 'get_result'],
		];
			$name = strtoupper(strtok(ltrim($sql), " \t\n\r("));
			$queryType = array('name'=>$name, 'handler'=>null);
			$queryType['handler'] = $handlers[$name] ?? null;
			return $queryType;
	}

	private function run_Mysqli_Query(string $sql, array $params, string $binds): array {
    	
		$dbObj = $this->create_DB_Link();
		$queryObj = array("queryType"=>null, "result"=>null, "error"=>null);
		if(isset($dbObj['error'])) {
			$queryObj['error'] = $dbObj['error'];
			return $queryObj;
		}
		else {
			
			$queryType = $this->get_Query_Type($sql);
			
			if(!isset($queryType['handler'])) {
				$queryObj['error'] = "No Query Type";
				return $queryObj;
			}
			
			try {
				mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

				$conn = $dbObj['dbLink'];
				$stmt = $conn->prepare($sql);
				$stmt->bind_param($binds, ...$params);
				$stmt->execute();
				$queryObj['queryType'] = $queryType['name'];

			} catch (mysqli_sql_exception $e) {
				error_log($e->getMessage());
				$queryObj['error'] = $e->getMessage();
				return $queryObj;
			}
			
			// Dynamically call method or read property using curly braces
    		$output = ($queryType['handler']['type'] === 'method')
        		? $stmt->{$queryType['handler']['name']}()
        		: $stmt->{$queryType['handler']['name']};

    		// If get_result() returned a mysqli_result object, fetch the rows
    		if ($output instanceof mysqli_result) {
        		$queryObj['result'] = $output->fetch_all(MYSQLI_ASSOC);
    		}
			else {
				$queryObj['result'] = $output;
			}

			return $queryObj;
		}
		//$queryObj['result'] = true; // Fallback for DDL queries (CREATE, DROP, etc.)
		//return $queryObj;
	}

	/*private function create_Auth_Record() {
		//$record = $this->check_For_Auth_Record();
		//return $record;
		if($record == 0) {
			$query = "Insert Into ".$this->dbTableName." (".$this->idFieldName.", ".
												   $this->sessionField[$this->af].", ".
												   $this->initialisationTokenField[$this->af].", ".
												   $this->pageField[$this->af].", ".
												   $this->tokenField[$this->af].", ".
												   $this->tokenHashField[$this->af].", ".
												   $this->dateCreatedField[$this->af].", ".
												   $this->visitorDetailsField[$this->af].") ".
												   "VALUES (0, '".
												   $this->sessionField[$this->av]."', ".
												   $this->initialisationTokenField[$this->av].", '".
												   $this->pageField[$this->av]."', ".
												   $this->tokenField[$this->av].", '".
												   $this->tokenHashField[$this->av]."', '".
												   $this->dateCreatedField[$this->av]."', '".
												   $this->visitorDetailsField[$this->av]."')";
			$query = $this->build_Insert_Query();
			$dbObj = $this->create_DB_Link();
			if(!isset($dbObj['error'])) {
				$result = $dbObj['dbLink']->query($query);
				$this->close_DB_Link($dbObj['dbLink']);
			}
		}
	}*/
	
	/*private function build_Select_Query($SELECT, $FIELDS_TO_INCLUDE, $WHERE_CLAUSE, $TABLE) {
		//return $WHERE_CLAUSE;
		$tbl = isset($TABLE) ? $TABLE : $this->dbTableName;
		$query = $SELECT." ".implode(", ", $FIELDS_TO_INCLUDE)." From ".$tbl;
		$where = array_fill(0, count($WHERE_CLAUSE), null);
		$w = 0;
		$sm = "";
		while($w < count($WHERE_CLAUSE)) {
			$where[$w] .= $WHERE_CLAUSE[$w][$this->af]." = ?";
			$w ++;
		}
		$query .= isset($where) ? " where ".implode(" AND ", $where) : "";
		return $query;
	}*/
	
	/*private function build_Insert_Query() {
		$query = "Insert Into ".$this->dbTableName." (".$this->idFieldName.", ".
												   $this->sessionField[$this->af].", ".
												   $this->initialisationTokenField[$this->af].", ".
												   $this->pageField[$this->af].", ".
												   $this->tokenField[$this->af].", ".
												   $this->tokenHashField[$this->af].", ".
												   $this->dateCreatedField[$this->af].", ".
												   $this->visitorDetailsField[$this->af].") ".
												   "VALUES (0, '".
												   $this->sessionField[$this->av]."', ".
												   $this->initialisationTokenField[$this->av].", '".
												   $this->pageField[$this->av]."', ".
												   $this->tokenField[$this->av].", '".
												   $this->tokenHashField[$this->av]."', '".
												   $this->dateCreatedField[$this->av]."', '".
												   $this->visitorDetailsField[$this->av]."')";
		//echo $query;
		return $query;
	}*/
	
	/*private function build_Update_Query(array $FIELDS_TO_UPDATE, array $WHERE_CLAUSE) : string {
		$query = "Update ".$this->dbTableName;
		$where = array();
		$w = 0;
		while($w < count($WHERE_CLAUSE)) {
			$sm = is_numeric($WHERE_CLAUSE[$w][$this->av]) ? "" : "'";
			$where[$w] = $WHERE_CLAUSE[$w][$this->af]." = ".$sm.$WHERE_CLAUSE[$w][$this->av].$sm;
			$w ++;
		}
		$set = array();
		$s = 0;
		while($s < count($FIELDS_TO_UPDATE)) {
			$sm = is_numeric($FIELDS_TO_UPDATE[$s][$this->av]) ? "" : "'";
			$set[$s] = $FIELDS_TO_UPDATE[$s][$this->af]." = ".$sm.$FIELDS_TO_UPDATE[$s][$this->av].$sm;
			$s ++;
		}
		$query .= isset($set) ? " set ".implode(", ", $set) : "";
		$query .= isset($where) ? " where ".implode(" AND ", $where) : "";
		//echo $query;
		return $query;
	}*/
	
	private function close_DB_Link(mysqli $dbObj) {
		$dbObj->close();
	}
	
	private function create_DB_Link() : array {
	
		static $dbLink = null;
		$returnArray = array('dbLink'=>null, 'error'=>null);
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

		if ($dbLink instanceof mysqli) {
        	try {
            	$dbLink->query('SELECT 1');
				$returnArray = ['dbLink'=>$dbLink];
            	return $returnArray;
        	} catch (mysqli_sql_exception $e) {
            	// Connection dropped; reset to reconnect below
            	$dbLink = null;
        	}
    	}

		try {
			$dbLink = new mysqli($this->DB_Credentials[0], $this->DB_Credentials[1], $this->DB_Credentials[2], $this->DB_Credentials[3]);
			$dbLink->set_charset('utf8mb4');
			$returnArray = ['dbLink'=>$dbLink];
			return $returnArray;
		} catch (mysqli_sql_exception $e) {
			error_log($e->getMessage());
			$dbLink = null;
			$returnArray = ['error'=>$e->getMessage()];
			return $returnArray;
		}
	}
	
}
?>