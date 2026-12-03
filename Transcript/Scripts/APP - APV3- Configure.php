<?php 
/*  
 *  Welcome to ProcessMaker 4 Script Editor 
 *  To access Environment Variables use getenv("ENV_VAR_NAME") 
 *  To access Request Data use $data 
 *  To access Configuration Data use $config 
 *  To preview your script, click the Run button using the provided input and config data 
 *  Return an array and it will be merged with the processes data 
 *  Example API to retrieve user email by their ID $api->users()->getUserById(1)['email'] 
 *  API Documentation https://github.com/ProcessMaker/docker-executor-php/tree/master/docs/sdk 
 */
$curTime = microtime(true);
$states0Date=date('m/d/Y H:i:s');
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
$apiToken = getenv('API_TOKEN');
$apiHost = getenv('API_HOST');
$onlyHost = getenv('HOST_URL');
$urlPathPsToolsPackage =  $apiHost.'/admin/package-proservice-tools/sql';
// Get dashboard url
$urlTranscript = getenv('DASHBOARD_TRANSCRIPT_URL');
$parsedUrl = parse_url($urlTranscript);
$urlTranscripWithoutHost = $parsedUrl['path'] ?? $urlTranscript;

$headers = [
    'Content-Type' => 'application/json',
    'Accept' => 'application/json',
    'Authorization' => 'Bearer ' . $apiToken
];
$client = new Client([
    'base_uri' => $apiHost,
    'verify' => false,
]);

$collectionsProcess=[
    'APP - APV3 - Coll-Configuration',
    'APP - APV1 - Coll- Application',
    'APP - APV1 - Coll- Grade Validation',
    'Semesters Dates'
];

$countCollProcess = count($collectionsProcess);

//Get Id from colections
$response = $client->get($apiHost . '/collections', [
    'headers' => $headers
]);
$result = $response->getBody()->getContents();
$dataDecode = json_decode($result, true)["data"];
$countColls = count($dataDecode);

for($y=0;$y<$countCollProcess;$y++){
    for($x=0;$x<$countColls;$x++){
        if($collectionsProcess[$y]==$dataDecode[$x]['name']){
            $name = str_replace(' ', '', $collectionsProcess[$y]);
            $colls[$name] = $dataDecode[$x]['id'];
        }
    }
}

$uri = '/collections/'.$colls['APP-APV3-Coll-Configuration'].'/records';
 $response = $client->get($apiHost . $uri, [
    'headers' => $headers
]);
$result = $response->getBody()->getContents();
$dataDecode = json_decode($result, true)["data"][0]["data"];

if (!empty($dataDecode['processVar'])) $counProcessVar=count($dataDecode['processVar']);
else $counProcessVar=0;
if (!empty($dataDecode['requestVar'])) $counRequestVar=count($dataDecode['requestVar']);
else $counRequestVar=0;
if (!empty($dataDecode['requestImg'])) $counrequestImg=count($dataDecode['requestImg']);
else $counrequestImg=0;

for($x=0;$x<$counProcessVar;$x++){
    $name = str_replace(' ', '', $dataDecode['processVar'][$x]['pro_var']);
    $processVar[$name.'_View'] = $dataDecode['processVar'][$x]['pro_status'];
    $processVar[$name.'_Data'] = $dataDecode['processVar'][$x]['pro_value'];
}

for($x=0;$x<$counRequestVar;$x++){
    $name = str_replace(' ', '', $dataDecode['requestVar'][$x]['req_var']);
    $requestVar[$name.'_View'] = $dataDecode['requestVar'][$x]['req_status'];
    $requestVar[$name.'_Data'] = $dataDecode['requestVar'][$x]['req_value'];
}

for($x=0;$x<$counrequestImg;$x++){
    $name = str_replace(' ', '', $dataDecode['requestImg'][$x]['app_name']);
    //Get Id from colections
    $responseUrl = $client->get($apiHost . '/files/'.$dataDecode['requestImg'][$x]['app_img']["id"], [
        'headers' => $headers
    ]);
    $resultUrl = $responseUrl->getBody()->getContents();
    $dataUrls = json_decode($resultUrl, true);
    $requestImg[$name] = $dataUrls["original_url"];
}

//validation variables for calcs
if ($requestVar["yearValidation_View"]=='true') $yearsAllow=$requestVar["yearValidation_Data"];
else $yearsAllow=100;

if ($requestVar["minCreditValid_View"]=='true') $minCreditValid=$requestVar["minCreditValid_Data"];
else $minCreditValid=0;

if ($requestVar["maxCreditValid_View"]=='true') $maxCreditValid=$requestVar["maxCreditValid_Data"];
else $maxCreditValid=7;

$response = $client->get($apiHost . '/collections/'.$colls['APP-APV1-Coll-GradeValidation'].'/records/', [
    'headers' => $headers
]);
$result = $response->getBody()->getContents();
$dataValidate = json_decode($result, true)["data"][0]["data"]["validation"];
if(!empty($dataValidate)) $countVal = count($dataValidate);
else $countVal=0;
$actualYear=date('Y');
$minimumYear= $actualYear-$yearsAllow;
$labelMinCredit="";
for($w=0;$w<$countVal;$w++){
    if(!empty($dataValidate[$w]["percentV"])) $range=explode("-",$dataValidate[$w]["percentV"]);
    else $range=[];

    if($w==0) $minCreAppr= $range[0];

    if($dataValidate[$w]["responseV"]=="Approved" && $minCreAppr> $range[0]){
        $labelMinCredit=$dataValidate[$w]["gradeV"];
        $minCreAppr=$range[0];
    }
    //in Progress new rule
    if($dataValidate[$w]["messageV"]=='Exception rule for grades in progress' && $dataValidate[$w]["responseV"]=='Approved') $validIPGrades[]=$dataValidate[$w]["gradeV"];
}
////---- TCE-start add upload_document_sftp
$uploadDocumentSftp = empty($data['upload_document_sftp']) ? false : $data['upload_document_sftp'];
////---- TCE-end add upload_document_sftp

$timeConsumed = round(microtime(true) - $curTime,3)*1000;
return [
    'colls'=>$colls,
    'processVar'=>$processVar,
    'requestVar'=>$requestVar,
    'requestImg'=>$requestImg,
    'requestID' => $data['_request']['id'],
    'caseNumber' => $data['_request']['case_number'],
    'caseTitle' => $data['_request']['case_title'],
    'urlPathPsToolsPackage' => $urlPathPsToolsPackage,
    "onlyHost"=>$onlyHost,
    'states0Date' => $states0Date,
    
    //validation for calcs
    'dataValidate'=>$dataValidate,
    'yearsAllow'=>$yearsAllow,
    'minCreditValid'=>$minCreditValid,
    'maxCreditValid'=>$maxCreditValid,
    'labelMinCredit'=>$labelMinCredit,
    'validIPGrades'=>$validIPGrades,

    "timeConsumed"=>$timeConsumed.' milliseconds',
    'urlTranscript'=>$urlTranscript,
    'urlTranscripWithoutHost'=>$urlTranscripWithoutHost,
    'upload_document_sftp' => $uploadDocumentSftp,
    'RevPath' => '',
];