<?php

//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

class AJAXManagerServer {
	
	private array $DB_Credentials;
	private array $sessionField;
	private array $pageField;
	private array $initialisationTokenField;
	private array $authorisationTokenField;
	private array $dateCreatedField;
	private array $pageDBIDField;
	private array $APIDBIDField;
	private array $ISKPagesDBIDField;
	private array $expiryDateTimeField;
	private array $visitorDetailsField;
	private array $ISKField;
	private array $ASKField;
	private array $APIField;
	private array $stackTrace;
	private string $ISKStoreName;
	private string $ASKStoreName;
	private string $af;
	private string $av;
	private string $returnCode;
	private int $iskTTLSeconds = 1440; // 24 minutes same as session expiration
	private int $askTTLSeconds = 1440; // 24 minutes same as session expiration
	
	// Class constructor.
	public function __construct(
		string $DB_HOST, 
		string $DB_USER, 
		string $DB_PASSWORD,
		string $DB_NAME, 
		string $DB_TABLE_NAME,
		string $PAGE_NAME
	) {
	
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}

		$this->DB_Credentials = array($DB_HOST, $DB_USER, $DB_PASSWORD, $DB_NAME);
		
		$this->af = "FIELD";
		$this->av = "VALUE";
		$this->returnCode = "";
		$this->ISKStoreName = "AMSIS";
		$this->ASKStoreName = "AMSAS";
		
		$this->authorisationTokenField = array($this->af=>"Authorisation_Token", $this->av=>"");
		$this->dateCreatedField = array($this->af=>"Date_Created", $this->av=>"");
		$this->expiryDateTimeField = array($this->af=>"Expiry_Date_Time", $this->av=>"");
		$this->initialisationTokenField = array($this->af=>"Initialisation_Token", $this->av=>"");
		$this->visitorDetailsField = array($this->af=>"Visitor_Details", $this->av=>"");
		$this->sessionField = array($this->af=>"Session_ID", $this->av=>session_id());
		$this->pageField = array($this->af=>"Page_Name", $this->av=>"");
		$this->APIField = array($this->af=>"API_Name", $this->av=>"");
		$this->pageDBIDField = array($this->af=>"Page_ID", $this->av=>0);
		$this->APIDBIDField = array($this->af=>"API_ID", $this->av=>0);
		$this->ISKPagesDBIDField = array($this->af=>"ISK_ID", $this->av=>0);
		$this->ISKField = array($this->af=>"ISK_Value", $this->av=>"");
		$this->ASKField = array($this->af=>"ASK_Value", $this->av=>"");
		
		$this->initialiseStackTrace();
		$this->initialise_ISK_Store();
		$this->initialise_ASK_Store();
		
	}
	
	// Intialise error message stack.      s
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

	// ####### Authorisation/Initialisation Token (ASK/ISK) session store methods. ########
	private function initialise_ASK_Store() {
		// Initialise session ASK store.
		if(!isset($_SESSION[$this->ASKStoreName])) {
			$_SESSION[$this->ASKStoreName] = array();
		}
	}

	private function initialise_ISK_Store() {
		// Initialise session ISK store.
		if(!isset($_SESSION[$this->ISKStoreName])) {
			$_SESSION[$this->ISKStoreName] = array();
		}
	}

	// ######### Cookie and header management methods. #########
	private function set_headers(string $authType, string $token, string $code) {
		$this->setCode($code); // Set global to store current status code.
		header($authType.": ".$token); // Set token header X-Init-Token or X-Auth-Token.
		header("Status-Code: ".$this->returnCode); // Set status code header.
	}

	private function set_Init_Cookies(string $cookieTokenName, string $initToken, string $code) {
		$this->setCode($code); // Set global to store current status code.
		// Set Init Cookie
		$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
		setcookie($cookieTokenName, $initToken, [
    		'expires'  => time() + 300,  // Expires in 5 minutes
    		'path'     => '/',           // Available across the entire domain
    		'secure'   => $isHttps,      // Only send over HTTPS (set to false for local HTTP testing)
    		'httponly' => true,          // Blocks JavaScript from accessing it via document.cookie
    		'samesite' => 'Lax'          // Protects against CSRF attacks
		]);
	}

	private function unset_Init_Cookies(string $cookieTokenName) {
		unset($_COOKIE[$cookieTokenName]); // Remove X-Init-Token from server variable.
		// Set cookie expiry to make client destroy X-Init-Token cookie for security.
		$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
		setcookie($cookieTokenName, '', [
			'expires'  => time() - 300,  // Expired 5 minutes ago
    		'path'     => '/',           // Available across the entire domain
    		'secure'   => $isHttps,      // Only send over HTTPS (set to false for local HTTP testing)
    		'httponly' => true,          // Blocks JavaScript from accessing it via document.cookie
    		'samesite' => 'Lax'          // Protects against CSRF attacks
		]);
	}

	// ######## ISK and ASK object creation methods. ##########
	private function initialise_ISK() : array {

		$now = new DateTimeImmutable();
		$expires = $now->modify("+{$this->iskTTLSeconds} seconds");

		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars();
		$this->initialisationTokenField[$this->av] = $this->get_Random_Token();
		$this->dateCreatedField[$this->av] = $now;
		$this->expiryDateTimeField[$this->av] = $expires->getTimestamp();
		
		$ISKProperties = array($this->sessionField[$this->af]=>$this->sessionField[$this->av],
							$this->visitorDetailsField[$this->af]=>$this->visitorDetailsField[$this->av],
							$this->pageField[$this->af]=>$this->pageField[$this->av],
							$this->initialisationTokenField[$this->af]=>$this->initialisationTokenField[$this->av],
							$this->dateCreatedField[$this->af]=>$this->dateCreatedField[$this->av],
							$this->pageDBIDField[$this->af]=>$this->pageDBIDField[$this->av],
							$this->expiryDateTimeField[$this->af]=>$this->expiryDateTimeField[$this->av]);
		
		$ISK = bin2hex(random_bytes(32));
		return array("ISK"=>$ISK, "ISKProperties"=>$ISKProperties);

	}

	private function initialise_ASK() : array {

		// Create date/time for creation and expiry of ASK.
		$now = new DateTimeImmutable();
		$expires = $now->modify("+{$this->askTTLSeconds} seconds");
		
		// Set globals to created date/times.
		$this->dateCreatedField[$this->av] 		  = $now;
		$this->expiryDateTimeField[$this->av] 	  = $expires->getTimestamp();
		$this->authorisationTokenField[$this->av] = $this->get_Random_Token();
		
		// Create ASK properties store for later validation.
		$ASKProperties = [
			$this->ISKField[$this->af]				  =>$this->ISKField[$this->av],
			$this->sessionField[$this->af]			  =>$this->sessionField[$this->av],
			$this->visitorDetailsField[$this->af]	  =>$this->visitorDetailsField[$this->av],
			$this->pageField[$this->af]				  =>$this->pageField[$this->av],
			$this->initialisationTokenField[$this->af]=>$this->initialisationTokenField[$this->av],
			$this->authorisationTokenField[$this->af] =>$this->authorisationTokenField[$this->av],
			$this->dateCreatedField[$this->af]		  =>$this->dateCreatedField[$this->av],
			$this->expiryDateTimeField[$this->af]	  =>$this->expiryDateTimeField[$this->av]
		];

		// Create new cryptographic ASK token and return ASK and properties.
		$ASK = bin2hex(random_bytes(32));
		return array("ASK"=>$ASK, "ASKProperties"=>$ASKProperties);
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

	// ########### http methods. ###########
	public function Query(string $METHOD) : string {
		if($METHOD == "GET" OR $METHOD == "") {
			return $_REQUEST['q'];
		}
		elseif($METHOD == "POST") {
			return $_POST['q'];
		}
		return "";
	}

	// ########### Return object management methods. ##########
	public function Response($DATA_TO_SEND) : string {
		$returnObj = $this->construct_Return_Object();
		$returnObj->DATA->TYPE = gettype($DATA_TO_SEND);
		$returnObj->DATA->VALUE = $DATA_TO_SEND;
		return json_encode($returnObj);
	}

	public function setCode(string $CODE) {
		$this->returnCode = $CODE;
	}
	
	private function construct_Return_Object() {
		$returnObj = (object) array("DATA"=> (object) array("TYPE"=>"Null", "VALUE"=>null));
		return $returnObj;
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
			return "'332'";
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
			return "'332'";
		}

		// Set variable to store new database record id of created ISK record.
		// Store the new ISK and properties in the session ISK store.
		// Set cookies to send the new ISK and status code to the visitor.
		$ISKProperties[$this->ISKPagesDBIDField[$this->af]] = $ISKResult['result'];
		$_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]] = $ISKProperties;
		$this->set_Init_Cookies('X-Init-Token', $this->ISKField[$this->av], "000");
		return "'000'";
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
		
		$this->ISKField[$this->av] 			  = $_COOKIE['X-Init-Token'] ?? ""; // Get ISK cookie.
		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars(); // Get visitors details.
		$this->unset_Init_Cookies('X-Init-Token'); // Clear ISK cookie for security.

		// Check if ISK was received in header
		if(empty($this->ISKField[$this->av])) {
			// No ISK received.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "225");
			return $this->Response("");
		}
		
		// Check if received ISK found in session store.
		$ISKProperties = $_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]] ?? false;
		if($ISKProperties === false) {
			// ISK expired or fake.  Not found in store.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}

		// Enforce ISK expiration.  Flush from store if ISK expired.
		if (isset($ISKProperties[$this->expiryDateTimeField[$this->af]]) 
			&& time() > $ISKProperties[$this->expiryDateTimeField[$this->af]]) {
			// ISK expired.  Flush and return error.
			unset($_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]]);
			$this->set_headers('X-Auth-Token', "", "215");
			return $this->Response("");
		}

		// Check if current session is same as ISK creation session.
		if($ISKProperties[$this->sessionField[$this->af]] !== $this->sessionField[$this->av]) {
			// Sessions don't match.  ISK not belong to visitor.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}
			
		// Check if visitor details are same as ISK creation visitor details.
		if($ISKProperties[$this->visitorDetailsField[$this->af]] !== $this->visitorDetailsField[$this->av]) {
			// Visitor details don't match.  ISK not belong to visitor.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return $this->Response("");
		}
		
		//**** ISK validation complete.  Can move on to creating and issuing ASK ****

		// Set globals from session stored variables.
		$this->pageField[$this->av] 			   = $ISKProperties[$this->pageField[$this->af]];
		$this->initialisationTokenField[$this->av] = $ISKProperties[$this->initialisationTokenField[$this->af]];
		$this->ISKPagesDBIDField[$this->av] 	   = $ISKProperties[$this->ISKPagesDBIDField[$this->af]];
		
		$ASKObj = $this->initialise_ASK(); // Create ASK for next asynchronous transaction.
		$this->ASKField[$this->av] = $ASKObj['ASK']; // Set global ASK to new ASK
		$ASKProperties = $ASKObj['ASKProperties']; // Set variable to new ASK properties.

		// Create database record for new ASK.
		$ASKResult = $this->create_ASK_Record();
		if(isset($ASKResult['error'])) {
			// Database problem set and return error.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "332");
			return $this->Response("");
		}
		// Create session record for new ASK and ASK properties.
		$_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] = $ASKProperties;
		
		// Set headers to send ASK and status code.
		$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "000");
		return $this->Response("");

	}

	//
	public function Authenticate(string $APIName) {
		
		// Get ASK header and visitor details.
		$this->ASKField[$this->av] 			  = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
		$this->visitorDetailsField[$this->av] = $this->get_Visitor_Vars();
		
		// Get the database id for the API.
		$APIObj = $this->get_API_DBID($APIName);
		if(isset($APIObj['error'])) {
			// Database problem set and return error.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "332");
			return false;
		}
		$this->APIDBIDField[$this->av] = (int)$APIObj['result'][0]['id'];

		// Check if ASK received in header.
		if(empty($this->ASKField[$this->av])) {
			//No ASK received.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "225");
			return false;
		}
		
		// Get received ASK properties from store.
		$ASKProperties = $_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] ?? false;
		if($ASKProperties == false) {
			// ASK not found in session store.  Doesn't match sender or ASK already used.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return false;
		}

		// Check if current session matches the session used to create ASK.
		if($ASKProperties[$this->sessionField[$this->af]] !== $this->sessionField[$this->av]) {
			// Sessions don't match.  ASK not belong to visitor.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return false;
		}
		
		// Check if visitor details match visitor details used to create ASK.
		if($ASKProperties[$this->visitorDetailsField[$this->af]] !== $this->visitorDetailsField[$this->av]) {
			// Visitor details don't match.  ASK not belong to visitor.
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "215");
			return false;
		}

		// Enforce ASK expiration. Flush if passed expiration.
		if (isset($ASKProperties[$this->expiryDateTimeField[$this->af]])
			&& time() > $ASKProperties[$this->expiryDateTimeField[$this->af]]) {
			// ASK expired.  Flush from store and return error.
			unset($_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]]);
			$this->set_headers('X-Auth-Token', "", "215");
			return false;
		}

		// Get parent ISK properties for ASK.
		$this->ISKField[$this->av] = $ASKProperties[$this->ISKField[$this->af]];
		$ISKProperties = $_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]] ?? false;
		if ($ISKProperties === false) {
			// Parent ISK not found in ISK store.
			unset($_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]]);
			$this->set_headers('X-Auth-Token', "", "215");
			return false;
		}

		// Enforce parent ISK expiration.  Flush ISK and ASK if passed expiration.
		if (isset($ISKProperties[$this->expiryDateTimeField[$this->af]]) 
			&& time() > $ISKProperties[$this->expiryDateTimeField[$this->af]]) {
			// Flush ISK and ASK from stores as parent ISK expired.
			unset($_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]]);
			unset($_SESSION[$this->ISKStoreName][$this->ISKField[$this->av]]);
			$this->set_headers('X-Auth-Token', "", "215");
			return false;
		}

		// Get stored id for page that requested the creation of ISK.
		$this->pageDBIDField[$this->av] 		   = $ISKProperties[$this->pageDBIDField[$this->af]];
		// Check if original page linked to ISK can access API.
		if(!$this->check_Page_API_Access()) {
			$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "221");
			// ISK and page doesn't have permission to access API.
			return false;
		}

		//**** ISK and ASK validation complete.  Can move on to creating and issuing ASK ****
		
		// Set globals from session stored variables.
		$this->pageField[$this->av] 			   = $ASKProperties[$this->pageField[$this->af]];
		$this->initialisationTokenField[$this->av] = $ISKProperties[$this->initialisationTokenField[$this->af]];
							
		// Consume old ASK and flush from store.
		unset($_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]]);
		
		// Create a new ASK for next asynchronous transaction.
		$ASKObj = $this->initialise_ASK();
		$this->ASKField[$this->av] = $ASKObj['ASK'];
		$newASKProperties = $ASKObj['ASKProperties'];
		
		// Create new database record for ASK.
		$resultObj = $this->create_ASK_Record();
		if(isset($resultObj['error'])) {
			// Database error creating ASK.  Set and return error.
			$this->setCode("234");
			return false;
		}

		// Create record in session ASK store for new ASK and properties.
		$_SESSION[$this->ASKStoreName][$this->ASKField[$this->av]] = $newASKProperties;
		// Set new ASK and Status Code headers with new token and code.
		$this->set_headers('X-Auth-Token', $this->ASKField[$this->av], "000");

		return true;
	}

	// ######## Sql construction methods section. #########
	private function create_ASK_Record() : array {
		
		// Create params array.
		$params = array(0,
						$this->ISKPagesDBIDField[$this->av],
						$this->ASKField[$this->av],
						$this->dateCreatedField[$this->av],
						$this->expiryDateTimeField[$this->av]
						);
		
		// Create data binds.
		$binds = "iisss";
		
		// Create sql statement to insert new ASK record.
		$sql = "INSERT INTO ISKASKs (id, ".
						$this->ISKPagesDBIDField[$this->af].", ".
						$this->ASKField[$this->af].", ".
						$this->dateCreatedField[$this->af].", ".
						$this->expiryDateTimeField[$this->af].
						") Values (?,?,?,?,?)";

		// Run query to insert new ASK record.
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;

	}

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
		$sql = "SELECT id FROM Pages WHERE ".$this->pageField[$this->af]." = ?";
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;
	}

	private function get_API_DBID(string $APIName) : array {
		
		$params = array($APIName);
		$binds = "s";
		$sql = "SELECT id FROM APIs WHERE ".$this->APIField[$this->af]." = ?";
		$resultObj = $this->run_Mysqli_Query($sql, $params, $binds);
		return $resultObj;
	}

	// ########## Database access and query methods. ##########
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
	}
	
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