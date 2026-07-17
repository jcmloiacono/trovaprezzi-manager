<?php
/*
 * 7 Pixel E-commerce base core library
 */
const LIGHT_RED = '#FF8888';

const PRODUCT_NAME = 'product_name';
const BRAND = 'brand';
const SHORT_PRODUCT_DESCRIPTION = 'short_product_description';
const PRODUCT_DESCRIPTION = 'product_description';
const ORIGINAL_PRODUCT_PRICE = 'original_product_price';
const PRODUCT_PRICE = 'product_price';
const PRODUCT_ID = 'product_id';
const PRODUCT_URL = 'product_url';
const AVAILABILITY = 'availability';
const NUM_AVAILABILITY = 'num_availability';
const CATEGORIES = 'categories';
const IMAGE_URL = 'image_url';
const SHIPPING_COST = 'shipping_cost';
const WEIGHT = 'weight';
const SKU_CODE = 'sku_code';
const EAN_CODE = 'ean_code';
const SHIPPING_TIME = 'shipping_time';
const COLOR = 'color';
const SIZE = 'size';
const IMAGE1 = 'image1';
const IMAGE2 = 'image2';
const IMAGE3 = 'image3';
const IMAGE4 = 'image4';
const IMAGE5 = 'image5';
const CUSTOM_PARAM1 = 'custom_param1';
const CUSTOM_PARAM2 = 'custom_param2';
const CUSTOM_PARAM3 = 'custom_param3';
const CUSTOM_PARAM4 = 'custom_param4';
const CUSTOM_PARAM5 = 'custom_param5';
const PROD_TYPE = 'prod_type';
const PARENT_ID = 'parent_id';
const CUSTOM_ID = 'custom_id';
const ISSPECIALPRICE = 'isspecialprice';
const PUBLISHED = 'published';


// $linePrinter->print_line($startRecord.
// "Product Name ".$datafeed_separator.
// "Brand".$datafeed_separator.
// "Short Product Description".$datafeed_separator.
// "Product Description".$datafeed_separator.
// "Original Product Price".$datafeed_separator.
// "Product Price".$datafeed_separator.
// "Product Id".$datafeed_separator.
// "Product URL".$datafeed_separator.
// "Availability".$datafeed_separator.
// "Num. Availability".$datafeed_separator.
// "Categories".$datafeed_separator.
// "Image URL".$datafeed_separator.
// "Shipping Cost".$datafeed_separator.
// "Weight".$datafeed_separator.
// "SKU code".$datafeed_separator.
// "EAN code".$datafeed_separator.
// "Shipping Time".$datafeed_separator.
// "Color".$datafeed_separator.
// "Size".$datafeed_separator.
// "Image1".$datafeed_separator.
// "Image2".$datafeed_separator.
// "Image3".$datafeed_separator.
// "Image4".$datafeed_separator.
// "Image5".$datafeed_separator.
// "CustomParam1".$datafeed_separator.
// "CustomParam2".$datafeed_separator.
// "CustomParam3".$datafeed_separator.
// "CustomParam4".$datafeed_separator.
// "CustomParam5".$datafeed_separator.
// "Prod Type".$datafeed_separator.
// "Is Special Price".$datafeed_separator.
// "Is for Sel . Pubblication".$datafeed_separator);


class Token
{
    public $token_public;
    private $token_secret;

    function __construct($token_public, $token_secret)
    {
        $this->token_public = $token_public;
        $this->token_secret = $token_secret;
    }

    function tokenEnabler($getArray){
        if (isset($getArray['token']) && ($getArray['token']==$this->token_secret)){
            return true;
        }
        return false;
    }

    function dieMessage() {
        return "Script correttamente installato - token per Trovaprezzi.it  ($this->token_public)";
    }

}

/*****************************************************/
/********Replace {0} {1} with string (in query)*******/
/********it was in "stringFunction.php ***************/
function FormatQuery($str){
    $numArgs = func_num_args() - 1;
    if($numArgs > 0) {
        $arg_list = array_slice(func_get_args(), 1);
        // start after $str
        for($i=0; $i < $numArgs; $i++) {
            $str = str_replace("{" . $i . "}", $arg_list[$i], $str);
        }
    }
    return $str;
}

function PrintHeaderForDebugInformations($platformName,
                                         $baseUrl,
                                         $image_url,
                                         $platformVersion,
                                         $pToken,
                                         $git_revision,
                                         $git_date,
                                         $ini_results)
{
    $debugIsEnabled = true;
    $phpversion = phpversion();
    $ini_values = array();
    foreach(array('max_execution_time',
                'memory_limit',
                'error_reporting',
                'display_errors',
                'log_errors',
                'mysql.connect_timeout') as $ini_param)
    {
        $ini_values[$ini_param] = ini_get($ini_param);
    }

    $headersLines = [
        ['header', "Git Revision", $git_revision],
        ['header', "Git Date", $git_date],
        ['header', "Platform Version", $platformVersion],
        ['header', "PublicToken", $pToken],
        ['header', "Base URL", $baseUrl],
        ['header', "Image Base URL", $image_url],
        ['header', "Current PHP Version", $phpversion],
        ['ini-value', "max_execution_time", "14400"],
        ["ini-value", "memory_limit", "2048M"],
        ["ini-value", "error_reporting", "0"],
        ["ini-value", "display_errors", "0"],
        ["ini-value", "log_errors", "0"],
        ["ini-value", "mysql.connect_timeout", "120"],
    ];
    $infoTable = new InfoTable();
    $lines = $infoTable->drawInfoTable($platformName, $debugIsEnabled,
                                       $ini_values, $ini_results, $headersLines);
    foreach($lines as $line) {
        echo $line;
    }
}

function printStyleTable(){
    echo '<style type="text/css">
                table.t1 { margin: 1em auto; font-family: Arial, Helvetica, sans-serif; }
                .t1 th, .t1 td { padding: 4px 8px; }
                .t1 thead th { background: #4f81bd; text-align: left; font-size: 15px; color: #fff; position: sticky; top: 0; z-index: 10;} 
                .t1 tr { border: 1px solid #95b3d7; }
                .t1 tbody th, .t1 tbody td { border-right: 1px solid #95b3d7; border-bottom: 1px solid #95b3d7; }
                .t1 tfoot th { background: #4f81bd; text-align: left; font-weight: normal; font-size: 10px; color: #fff; }
              </style>';
}

function printTableAnchor() {
    echo '<a name="products"/>';
}

class HtmlCleaner
{
    private $cleanMode;
    private $descLength;

    function __construct($cleanMode, $descLength)
    {
        $this->cleanMode = $cleanMode;
        $this->descLength = $descLength;
    }

    function cleanHtml($string)
    {
        return $this->cleanHtmlWithLength($string, $this->descLength);
    }

    function cleanHtmlWithLength($string, $length)
    {
        if (!$string) return;

        switch($this->cleanMode){
            case "off":
                $string = str_replace("'<script[^>]*?>.*?</script>'si", "" ,$string);
                $string = str_replace("'&(quot|#34);'i", "ii" ,$string);
                $string = str_replace("'&(iexcl|#161);'i", chr(161) ,$string);
                $string = str_replace("'&(cent|#162);'i", chr(162) ,$string);
                $string = str_replace("'&(reg|#174);'i", chr(174) ,$string);
                $string = str_replace("'&(pound|#163);'i", chr(163) ,$string);
                $string = str_replace("'&(copy|#169);'i", chr(169) ,$string);
                $string = str_replace("'&#(\d+);'e", "chr(\\1)" ,$string);
                $string = str_replace("'&(reg|#174);'i", "&reg;",$string);
                $string = str_replace("'&#8482;'i", "<sup><small>TM</small></sup>",$string);
                $string = str_replace("'&#149;'i", "&bull;",$string);
                $string = str_replace("'&#151;'i", "-",$string);
                //New Line exceptions
                $string = str_replace("'([\r\n])[\s]+'", "<br />" ,$string);
                $string = str_replace("'([\r])+'", "<br />" ,$string);
                $string = str_replace("'([\n])+'", "<br />" ,$string);
                $string = str_replace("\r", "<br />",$string);
                $string = str_replace("\n", "<br />",$string);
                $string = str_replace("\r\n", "<br />",$string);
                $string = str_replace("’", "'",$string);

                break;
            case "on":
                $string = strip_tags($string);
                $string = str_replace("'<script[^>]*?>.*?</script>'si", "" ,$string);
                $string = str_replace("'<[\/\!]*?[^<>]*?>'si", "" ,$string);
                $string = str_replace("'([\r\n])[\s]+'", "" ,$string);
                $string = str_replace("'([\r])+'", "" ,$string);
                $string = str_replace("'([\n])+'", "" ,$string);
                $string = str_replace("'&(quot|#34);'i", "ii" ,$string);
                $string = str_replace("'&(amp|#38);'i", "&" ,$string);
                $string = str_replace("'&(lt|#60);'i", "<" ,$string);
                $string = str_replace("'&(gt|#62);'i", ">" ,$string);
                $string = str_replace("'&(nbsp|#160);'i", " " ,$string);
                $string = str_replace("'&(iexcl|#161);'i", chr(161) ,$string);
                $string = str_replace("'&(cent|#162);'i", chr(162) ,$string);
                $string = str_replace("'&(pound|#163);'i", chr(163) ,$string);
                $string = str_replace("'&(copy|#169);'i", chr(169) ,$string);
                $string = str_replace("<br />", " ",$string);
                $string = str_replace("\n", " ",$string);
                $string = str_replace("<p>", " ",$string);
                $string = str_replace("</p>", " ",$string);
                $string = str_replace("\r", "",$string);
                $string = str_replace("'&#(\d+);'e", "chr(\\1)" ,$string);
                $string = str_replace("'&(reg|#174);'i", "&reg;",$string);
                $string = str_replace("'&#8482;'i", "<sup><small>TM</small></sup>",$string);
                $string = str_replace("'&#149;'i", "&bull;",$string);
                $string = str_replace("'&#151;'i", "-",$string);
                $string = str_replace("’", "'",$string);
        }

        $string = substr($string,0,intval($length));
        return $string;
    }
}

interface OfferPrinter
{
    function printOffer($items, $params, $attributeArray, $color);
}

class XmlOfferPrinter implements OfferPrinter
{
    private $xmlw;
    /** @var HtmlCleaner */
    private $cleaner;

    /**
     * @param $xmlw
     * @param HtmlCleaner $cleaner
     */
    public function __construct($xmlw, $cleaner)
    {
        $this->xmlw = $xmlw;
        $this->cleaner = $cleaner;
    }

    function printOffer($items, $params, $attributeArray, $color)
    {
        $this->xmlw->startElement("Offer");
        foreach($items as $item) {
            if(!$item['element']) {
                continue;
            }

            if($item['element'] == "Categories") {
                $cdata = $this->cleaner->cleanHtml($item['value']);
            } else {
                $cdata = $item['value'];
            }

            $this->addElementWithCData($item['element'], $cdata);
        }
        $this->xmlw->endElement();
        return '';
    }

    function addElementWithCData($element, $cdata)
    {
        $this->xmlw->startElement($element);
        $this->xmlw->writeCdata($cdata);
        $this->xmlw->endElement();
    }
}

class TablePrinter implements OfferPrinter
{
    /**
     * @var Separators
     */
    private  $separators;

    /**
     * @param Separators $separators
     * @param ValuePrinter $listingPrinter
     */
    public $listingPrinter;
    function __construct($separators, $listingPrinter)
    {
        $this->separators = $separators;
        $this->listingPrinter = $listingPrinter;
    }

    /**
     * @param $values
     * @param $params
     * @param Separator $separators
     * @param $attributeArray
     * @param ValuePrinter $listingPrinter
     * @return string
     */
    function printOffer($items, $params, $attributeArray, $color)
    {
        $listingRow = $this->separators->startRecord;

        foreach($items as $item) {
            $value = $item['value'];
            $listingRow .= $this->listingPrinter->printValue($value, $color) . $this->separators->datafeed_separator;
        }

        $listingRow .= $this->appendAttributes($params, $attributeArray);

        return $listingRow;
    }

    /**
     * @param $params
     * @param $attributeArray
     * @return string
     */
    function appendAttributes($params, $attributeArray)
    {
        if ($params != "off") {
            if (is_array($attributeArray)) {
                if ($this->separators->datafeed_separator == "") {
                    $attributes = implode(" ~ ", $attributeArray);
                } else {
                    $attributes = "";
                    foreach ($attributeArray as $att) {
                        $attributes .= $att . $this->separators->datafeed_separator;
                    }
                }
            } else {
                $attributes = $attributeArray;
            }
            return $attributes . $this->separators->endRecord;
        } else {
            return "/" . $this->separators->endRecord;
        }
    }

}

function makeViewMode()
{
    return new MyViewMode();
}

interface PlatformParams
{
    function platformSpecificParams($getArray, $core);
}

class CoreFunctions
{
    private $escaper;
    /**
     * @param $escapeAllowed boolean
     */
    function __construct($escapeAllowed){
      date_default_timezone_set('Europe/Rome');
      $this->escaper = new HtmlEscaper($escapeAllowed);
    }

    function ParseNumericParameter($getArray, $param, $default="") {
        return (isset($getArray[$param]) && is_numeric($getArray[$param])) ? "".intval($getArray[$param]) : $default;
    }

    function ParseTextParameterStripTags($getArray, $param, $default="") {
        if(isset($getArray[$param]) && ("" !== $getArray[$param])) {
            return strip_tags($getArray[$param]);
        } else {
            return $default;
        }
    }

    function ParseDfseparatorStripTags($getArray) {
        $param = 'dfseparator';
        if (isset($getArray[$param]) && $getArray[$param] == 'hashtag') {
            return '#';
        }
        return $this->ParseTextParameterStripTags($getArray, $param, "|");
    }

    function ParseArrayTextParameterStripTags($getArray, $paramName, $default="") {
        if(isset($getArray[$paramName]) && ("" !== $getArray[$paramName])) {
            $paramValue = $getArray[$paramName];
            if(is_array($paramValue)) {
                return array_map('strip_tags', $paramValue);
            } else {
                return strip_tags($getArray[$paramName]);
            }
        } else {
            return $default;
        }
    }

    /** @return array */
    function ParseTextParameterStripTagsNoDefault($getArray, $paramName) {
        if(array_key_exists($paramName, $getArray)) {
            return [$paramName => strip_tags($getArray[$paramName])];
        }
        return [];
    }

    function ParseBoolParameter($getArray, $param, $default="") {
        return $this->ParseAcceptedValues($getArray, $param, array('on', 'off'), $default);
    }

    function ParseBoolParameterWithY($getArray, $param, $default="") {
        $parsedValue =  $this->ParseAcceptedValues($getArray, $param, array('on', 'y', 'off'), $default);
        if ($parsedValue === 'y') {
            return 'on';
        }

        return $parsedValue;
    }

    function ParseNameMode($getArray, $param)
    {
        return $this->ParseAcceptedValues($getArray, $param, array('KV', 'TP'), "TP");
    }

    function ParseAcceptedValues($getArray, $param, $accepted_value, $default)
    {
        return (isset($getArray[$param]) && (in_array($getArray[$param], $accepted_value))) ? $getArray[$param] : $default;
    }

    function PreventInjection($query, $filter, $dbh){
        $sth = $dbh->prepare($query, [PDO::ATTR_CURSOR => PDO::CURSOR_FWDONLY]);
        $sth->execute($filter);
        //$sth->execute([':id' => $id]);
        return $sth;
    }

    function startTime() {
        return time();
    }

    function willPrintHtml() {
        $viewMode = new MyViewMode();
        return $viewMode->isDebugEnabled() || $viewMode->AdvancedDebugIsEnabled() || $viewMode->merchantView();
    }

    function willPrintXML() {
        $viewMode = new MyViewMode();
        return $viewMode->willPrintXML();
    }

    /*****************************************************/
    /********Set debugnoprod parameter globally***********/
    /*****************************************************/
    function merchantView(){
        return (new MyViewMode())->merchantView();
    }

    function isDevelopmentView()
    {
        return (new MyViewMode())->isDevelopmentView();
    }

    /*****************************************************/
/********Get Parameters via url, platform separated***/
/*****************************************************/
    function paramsViaURL($getArray, $platform){
        //Parametri comuni sempre presenti
        $allParams['debug'] = 		    $this->ParseTextParameterStripTags($getArray, 'debug','nein');
        $allParams['err'] = 		    $this->ParseBoolParameter($getArray, 'err','off');
        $allParams['v'] = 		        $this->ParseBoolParameter($getArray, 'v','off');
        $allParams['xml'] = 			$this->ParseBoolParameter($getArray, 'xml','off');
        $allParams['limit'] = 		    $this->ParseNumericParameter($getArray, 'limit',"0");
        $allParams['ship_time'] = 		$this->ParseTextParameterStripTags($getArray, 'ship_time');
        $allParams['desc_lenght'] = 	$this->ParseNumericParameter($getArray, 'desc_lenght',"355");
        $allParams['selection'] = 		$this->ParseTextParameterStripTags($getArray, 'selection');
        $allParams['unselection'] = 	$this->ParseTextParameterStripTags($getArray, 'unselection');
        $allParams['clean_mode'] = 		$this->ParseBoolParameter($getArray, 'clean_mode','on');
        $allParams['dfseparator']=		$this->ParseDfseparatorStripTags($getArray);
        $allParams['dfseparatorp']=		$this->ParseTextParameterStripTags($getArray, 'dfseparatorp');
        $allParams['color_code']=		$this->ParseTextParameterStripTags($getArray, 'color_code');
        $allParams['params'] =        	$this->ParseBoolParameter($getArray, 'params','off');
        $allParams['force_https'] =   	$this->ParseBoolParameter($getArray, 'force_https','off');
		$allParams['min_quantity'] = 	$this->ParseTextParameterStripTags($getArray, 'min_quantity',"default");
	    $allParams['customparam1'] = 	$this->ParseTextParameterStripTags($getArray, 'customparam1','none');
	    $allParams['customparam2'] = 	$this->ParseTextParameterStripTags($getArray, 'customparam2','none');
	    $allParams['customparam3'] = 	$this->ParseTextParameterStripTags($getArray, 'customparam3','none');
	    $allParams['customparam4'] = 	$this->ParseTextParameterStripTags($getArray, 'customparam4','none');
	    $allParams['customparam5'] = 	$this->ParseTextParameterStripTags($getArray, 'customparam5','none');
	    $allParams['custom_id'] = 		$this->ParseTextParameterStripTags($getArray, 'custom_id', false);
	    $allParams['regular_price'] = 	$this->ParseTextParameterStripTags($getArray, 'regular_price','sql');
        $allParams['dump_attributes'] =   	$this->ParseBoolParameter($getArray, 'dump_attributes','off');
        $allParams['dump_product'] =   	$this->ParseBoolParameter($getArray, 'dump_product','off');
        $allParams['dump_products_ids'] = $this->ParseBoolParameter($getArray, 'dump_products_ids','off');
        $allParams['unique'] =          $this->ParseBoolParameter($getArray, 'unique','on');
        $allParams['flush'] =           $this->ParseBoolParameter($getArray, 'flush','off');
        $allParams['only_available'] =  $this->ParseBoolParameterWithY($getArray, 'only_available','off');
        $allParams['printQuery']     =  $this->ParseBoolParameter($getArray, 'printQuery','off');
        $allParams['shopId']         =  $this->ParseNumericParameter($getArray, 'shopId',"");
        $allParams['sleep']          =  $this->ParseNumericParameter($getArray, 'sleep',"off");
        $allParams['exclude_from_name'] = $this->ParseTextParameterStripTags($getArray, 'exclude_from_name',"");
	    $allParams = array_merge($allParams, $this->ParseTextParameterStripTagsNoDefault($getArray, 'productId'));

        //Call Platform Specific params in Platform Specific CoreFunction
        $allPltParams=$platform->platformSpecificParams($getArray, $this);
        //Merging
        $allParams=array_merge($allParams,$allPltParams);
        //Normalizing params on/off
        foreach ($allParams as $key => $Param) {
            if (isset($Param[$key]) && (strtolower($Param[$key]) == "y" || strtolower($Param[$key]) == "on" || strtolower($Param[$key]) == "yes"  || strtolower($Param[$key]) == "ok" || strtolower($Param[$key]) == "once")) {
    		      $allParams[$key] = "on";
            }elseif(isset($Param[$key]) && (strtolower($Param[$key]) == "n" || strtolower($Param[$key]) == "off" || strtolower($Param[$key]) == "no"  || strtolower($Param[$key]) == "of")){
				      $allParams[$key] = "off";
			      }
        }
        return $allParams;
    }

/*****************************************************/
/********Print parametera Table *********************/
/*****************************************************/
    function printParamsTable($allParams){
        if($this->merchantView()) return;
        $debugIsEnabled = isDebugEnabled();
        $showOnlyAvailableProducts = $allParams['only_available'] == "on";

        $lines = $this->paramsTable($debugIsEnabled, $showOnlyAvailableProducts, $allParams);

        foreach($lines as $line) {
            echo $line . PHP_EOL;
        }
        if($debugIsEnabled) {
            echo <<<EOF
<h1>Cosa fare se le disponibilità delle taglie non sono allineate a quelle del sito del merchant?</h1>
<p>
<ul>
    <li>su prestashop: usare <code>&only_available=on</code></li>
    <li>su magento: usare <code>&only_available=on</code></li>
    <li>su woocommerce: mostra già solo le taglie con stock quantity &gt; 0</li>
</ul>
</p>
<h1>Come estrarre taglie multiple</h1>
<p>
Nel caso semplice il parametro <code>size_code=</code> viene usato per estrarre
solo un tipo di taglia: <code>size_code=attributo_taglia</code>.
</p>  
<p>Lo script per gli e-commerce Magento, Prestashop e Woocommerce permette anche di estrarre taglie multiple. Per farlo è aggiungere 
più volte il parametro <code>size_code[]=attributo_taglia</code>.
</p>
<p>Per esempio:
<code><pre>
http://store.example.org/7p_prestashop.php?token=...&size_code[]=taglia+uomo&size_code[]=taglia+bambino
</pre></code>
</p>
<h1>Usare dei valori con gli spazi per i parametri</h1>
<p>
Quando vogliamo dare un valore che contiene spazi ad un parametro dello script
bisogna usare il segno più ("+") al posto dello spazio.
</p>
<p>Per esempio se vogliamo dire <code>size_code=taglia bambino</code> dobbiamo 
scrivere:</p>
<code><pre>
http://store.example.org/7p_prestashop.php?token=...&size_code=taglia+bambino
</pre></code>

<h1>Cosa fare in caso di URL errate (in Magento)?</h1>
<ul>
    <li>Provare subito <code>&seo=s5</code></li>
    <li>Provare ad aggiungere <code>&addlang=it</code> (mantenendo <code>&seo=s5</code>)</li>
</ul>
<h1>Cosa fare in caso di prezzi errati?</h1>
<ul>
    <li>Prima di tutto verifica che le URL puntino ai prodotti giusti, a volte c'è 
    il parametro <strong><code>seo</code></strong> sbagliato e i prezzi sembrano 
    sbagliati a causa del fatto che i link sono sbagliati. In magento il valore 
    <code>&seo=s5</code> sembra funzionare con tutti i siti.</li>  
    <li>Con Magento lo script utilizza già i parametri migliori per la 
    versione (Magento 1 o Magento 2), non è più necessario impostare manualmente 
    alcun parametro, in caso di prezzi errati con Magento, contattare il reparto
    script</li>
</ul>

<h1>Cosa fare in caso di pagina bianca?</h1>
<p>
Come prima cosa provare ad aggiugnere <strong><code>&err=n</code></strong>.
Se il problema persistep rovare ad applicare il parametro 
<strong><code>&err=-1</code></strong> e poi aprire un ticket al reparto script.
</p>

<h1>Cosa fare se il server del merchant è lento?</h1>
<p>A volte, quando il server del merchant è lento può venire utile l'opzione
<strong><code>&limit=</code></strong>. Ad esempio io faccio prima le prove
con <code>&limit=100</code> poi quando mi sembra che tutto funziona tolgo il 
parametro <code>limit=</code> per vedere se il server continua a rispondere 
correttamente anche quando produce la lista completa. </p>

<h1>Per far visualizzare una sola offerta</h1>
<p>
Per far visualizzare una sola offerta si può aggiungere 
<code>&productId=123</code> dove al posto di <code>123</code> va messo il 
"Product Id" del prodotto.
</p>
<h1>Cosa fare se le immagini non vengono trovate</h1>
<p>
<ul>
<li>su <strong>PrestaShop</strong> prova ad usare 
    <code>&image_selected=first</code></li>
</ul>
</p>
<h1>Cosa fare se alcuni prodotti non vengono trovati</h1>
<ul>
<p>
<li>
Lo script non supporta prodotti "grouped" (Magento, Woocommerce) e prodotti "bundle" (Magento), perché questo tipo di prodotti non possono essere pubblicati su Trovaprezzi.
Per controllare se un prodotto è stato nascosto per questo motivo, passare alla vista di debug con "debug=debugme". I prodotti nascosti saranno mostrati con sfondo rosso.
</li>
</p>
<p>
<li>
Con la vista di debug viene fornita una tabella con i nomi dei prodotti divisi per visibilità.
Visibility con valore <strong>4</strong> identifica i prodotti normalmente disponibili.
Visibility con valore <strong>2</strong> e <strong>3</strong> identifica i prodotti disponibili per la ricerca.
Nella tabella dei prodotti lo sfondo rosso identifica i prodotti che potrebbero essere disponibili per la ricerca. (Funzionalità valida per Magento.)
</p>
<p>su <strong>Magento</strong> per avere anche i prodotti disponibili per la ricerca nel catalogo prova ad usare 
    <code>&ignorevisibility=on</code></p>
</ul>
</p>
EOF;
        }

    }

    function paramsTable($debugIsEnabled, $showOnlyAvailableProducts, $allParams) {
        $lines = [];
        if ($showOnlyAvailableProducts){ $allParams['only_available'] = "on";}else{ $allParams['only_available'] = "off";}
        if ($debugIsEnabled){
            $lines[] = "<b>Active Parameters List</b></br><table style='border:1px solid black;'><thead style='border:1px solid black;'><tr>";
            $lines[] = "<td><b>Name</b></td><td><b>Status</b></td><td><b>Description</b></td><td><b>Possible Values</b></td></thead>";
            $lines[] = "<tbody><tr>";

            // questa lista include le descrizioni di tutti i parametri di tutte le piattaforme.
            // paramTableRow controlla che i parametri siano presenti in $allParams.
            // in questo modo, i parametri compaiono solo 
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'debug'            , "Attiva Debug Mode"                                                                             , "[ ][debugme][noprod]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'limit'            , "set print limit, in case of combinations the limit is applied to configurable"                 , "Any number "));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'xml'              , "Attiva la stampa XML"                                                                          , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'only_available'   , "Show Only Available Products"                                                                  , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'combinations'     , "Show all combinations"                                                                         , "[on][tp][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'desc_lenght'      , "Set the max chars of the LongDescription (350 by default)"                                     , "Any number (imho max 2000)"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'dfseparator'      , "set the DataFeed separator for listing" , "Separatore dei campi csv. Opzioni: dfseparator=| dfseparator=; dfseparator=, dfseparator=$ oppure dfseparator=hashtag (scritto a parole) per #"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'clean_mode'       , "Set the cleanText... IF \"off\" all the HTML are cleaned, ELSE we print all"                   , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'err'              , "Try to Hide the Errors/Warnings/Notice/StrictStandard of the Script"                           , "[ ][-1][n]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'selection'        , "Set the Product Selection"                                                                     , "att.name in Woocomm,att.name in Magento,cat.id in Prestashop, storeId in opencart"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'unselection'      , "Set the Product UnSelection"                                                                   , "att.name in Woocomm,att.name in Magento,cat.id in Prestashop, storeId in opencart"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'selectionvalue' , "Specify the value for the Selection attribute", "Attribute value"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'unselectionvalue' , "Specify the value for the Unselection attribute: for example, <code>&unselection=size&unselectionvalue=2ml</code>", "Attribute value"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'customparam1'     , "Fill with custom Parameters Field"                                                             , "[][none]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'customparam2'     , "Fill with custom Parameters Field"                                                             , "[][none]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'customparam3'     , "Fill with custom Parameters Field"                                                             , "[][none]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'customparam4'     , "Fill with custom Parameters Field"                                                             , "[][none]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'customparam5'     , "Fill with custom Parameters Field"                                                             , "[][none]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'custom_id'        , "Popola il campo custom_id combinando altri campi. Esempio: custom_id=parent_id,color,size,sku"  , "Campi separati da virgola"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'params'           , "Fill the Parameters Field. Only valid in debug mode."                                                                     , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'langid'           , "Set the language of the active website"                                                        , "[ ][1][2] ... "));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'name_mode'        , "Set the mode of name (KV or TP) in case of custom attributes"                                  , "[TP][KV]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'seo'              , "Set the rewriting mode of urls"                                                                , "[off][on][s1][s2][s3][s4][s5][s6][s7][s8]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'image_size'       , "Set the size of the image extracted (large-default, per example)"                              , "[large-default][small-default]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'get_mode'         , "Set the mode of query (KV [default], SM or 14)"                                                , "[KV][SM][14]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'image_selected'   , "Set the image_url of the alternavive image."                                                   , "[on][off][first]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'category_mode'    , "Metodo per estrarre le categorie. ".
                                                                                                                 "Il &amp;category_mode=3 estrae tutto l'albero dalla macro alla foglia (ma funziona solo su PrestaShop)", "[1][2][3]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'version'          , "Set the version"                                                                               , "version ('lecay' for magento)"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'addlang'          , "Set the lang to add in URL"                                                                    , "lang ('it' for magento)"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'tpavailability'   , "Set the availability for TP (the 'Disponibile/0' situation)"                                   , "[on][off]" ));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'ean_code'         , "Set the parameter setted by the Merchant for the EAN"                                          , "the name of the customfield, created by merchant as the EAN field"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'brand_code'       , "Set the parameter setted by the Merchant for the Brand"                                        , "the name of the customfield, created by merchant as the BRAND field"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'color_code'       , "Set the parameter setted by the Merchant for the Color"                                        , "the name of the customfield, created by merchant as the COLOR field"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'size_code'       , "Set the parameter setted by the Merchant for the Size"                                          , "the name of the customfield, created by merchant as the SIZE field"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'add_gtin'         , "Add the GTIN field"                                                                            , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'add_ean'          , "Add the EAN field"                                                                             , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'min_quantity'     , "Use the Min Quantity to calculate the price. Not available for Woocommerce: min_quantity is implemented by external plugins", "[default][indesc][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'setting_field'    , "Set the field of settingsTable.. if PDO Excepion error Try this"                               , "[code][group]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'weightMinQuantity', "Set the weigh of the min_q pack"                                                               , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'store'            , "Set the Store ID, if empty set the default storeID"                                            , "Any number"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'websiteid'        , "Set the website ID, if empty set the default websiteID, if =0 autoGet, else 1"                 , "Any number"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'webstoredef'      , "Enable store/website default : set '-1' to disable"                                            , "[0][-1]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'force_https'      , "Set if http (off) or https (on)"                                                               , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'iva_originalprice', "Set the VAT (iva) for ORIGINAL PRICES, the other prods is calculated by script"                , "Any number"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'iva_specialprice' , "Set the VAT (iva) for SPECIAL PRICES, the other prods is calculated by script"                 , "Any number"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'iva'              , "Set the VAT (iva)"                                                                             , "Any number [off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'finalprice_mod'   , "Set the FinalPrice extract method"                                                             , "[1][2][3][4][5]" ));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'specialprice'     , "Definisce il modo in cui viene calcolato il final price (vale solo per magento)"               , "[product][catalog][chirag][chirag,catalog][product,catalog]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'originalprice'    , "Definisce il modo in cui viene calcolato il prezzo originale (vale solo per magento)"          , "[sql][chirag]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'prefix'           , "Set the database table prefix to override default one"                                         , "Any value" ));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'paramsname'       , "Set the fiell to be printed in name"                                                           , "Any value, semicolon separated" ));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'custom_options'   , "Open/Close custom options"                                                                     , "[on][off] "));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'taxinfield'       , "Il prezzo finale ha l'iva calcolata attraverso un capo/parametro del merchant"                 , "Any param"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'ship_time'        , "Set the shipping time"                                                                         , "A string like [1-5] to read \"From 1 to 5 days\" "));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'attribute_mode'   , "Modalità di lettura degli attributi del prodotto"                                              , "[magento1][sql]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'flush'            , "Da mettere 'on' quando ci sono problemi di timeout su cloudflare (sperimentale, per ora funziona solo su woocommerce). Default: off." , "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'shopId'           , "Solo per Prestashop" , "un numero"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'sleep'            , "Aspetta alcuni secondi tra una stampa di un prodotto e del successivo (default:off), solo su Prestashop" , "un numero|off"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'ignorevisibility' , "Permette di avere disponibili a catalogo anche i prodotti che in magento hanno visibility di ricerca", "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'unit_price' , "Per i prodotti che hanno un prezzo unitario non vuoto, estrai il prezzo unitario invece di quello normale", "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'shipping_cost' , "Prova ad estrarre le spese di spedizione", "[on][off]"));
            $lines = array_merge($lines, $this->paramTableRow($allParams, 'exclude_from_name' , "Per le varianti, scegli quali attributi NON aggiungere al nome del prodotto. Esempio: exclude_from_name=size. Si possono escludere più attributi separandoli con una virgola. Usare exclude_from_name=ALL per escludere tutto e quindi non modificare il nome", "Any merchant attributes"));
            $lines[] = "</tbody></table></br>";
        }
        return $lines;
    }

    function paramTableRow($allParams, $param, $description, $possibleValues) {
        $lines = array();
        if (array_key_exists($param, $allParams)){
            $paramValue = $allParams[$param];
            if(is_array($paramValue)) {
                $toPrint = json_encode($paramValue, JSON_PRETTY_PRINT);
            } else {
                $toPrint = $paramValue;
            }
            $lines[] = (
                "<tr>" .
                "<td>" . "$param=" . "</td>" .
                "<td>" . htmlentities((string) $toPrint) . "</td>" .
                "<td>" . $description . "</td>" .
                "<td>" . "$possibleValues</td>" .
                "</tr>");
        }
        return $lines;
    }

/*****************************************************/
/********Clean special Char in Category field*********/
/*****************************************************/
    function  NormalizedCategory($categoryName,$dfseparator){
  		  $categoryName = strip_tags($categoryName);
  		  $categoryName = str_replace(" > ", ";", $categoryName);
  		  $categoryName = str_replace("> ", ";", $categoryName);
  		  $categoryName = str_replace(" >", ";", $categoryName);
  		  $categoryName = str_replace(">", ";", $categoryName);
  		  $categoryName = str_replace(" ;;", ";", $categoryName);
  		  $categoryName = str_replace(";;", ";", $categoryName);
  		  $categoryName = str_replace(" ; ", ";", $categoryName);
  		  $categoryName = str_replace(" ;", ";", $categoryName);
  		  $categoryName = str_replace("; ", ";", $categoryName);
  		  $categoryName = str_replace("|", ";", $categoryName);
  		  $categoryName = str_replace($dfseparator, ";", $categoryName);
  		  $categoryName = strtolower ($categoryName);
        return $categoryName;
    }

    function PrintListingHeader($params, $datafeed_separator, $xmlw, $pcheck, $linePrinter)
    {

		if($this->willPrintXML()){
			$xmlw->openMemory();
			$xmlw->startDocument("1.0", 'UTF-8');
			$xmlw->startElement("Products");
			echo $xmlw->outputMemory();
			return;
		}

		 $endRecord="<endrecord>". PHP_EOL;
        $startRecord="";

        if(isDebugEnabled()){
			printStyleTable();
			printTableAnchor();
            $datafeed_separator = "</th><th>";
            $startRecord="<table class='t1'><tr><thead><tr><th>";
            $endRecord="</th></tr></thead><tbody>";
        }

        $linePrinter->print_line($startRecord.
			    PRODUCT_NAME.$datafeed_separator.
			    BRAND.$datafeed_separator.
			    SHORT_PRODUCT_DESCRIPTION.$datafeed_separator.
			    PRODUCT_DESCRIPTION.$datafeed_separator.
			    ORIGINAL_PRODUCT_PRICE.$datafeed_separator.
			    PRODUCT_PRICE.$datafeed_separator.
			    PRODUCT_ID.$datafeed_separator.
			    PRODUCT_URL.$datafeed_separator.
			    AVAILABILITY.$datafeed_separator.
			    NUM_AVAILABILITY.$datafeed_separator.
			    CATEGORIES.$datafeed_separator.
			    IMAGE_URL.$datafeed_separator.
			    SHIPPING_COST.$datafeed_separator.
			    WEIGHT.$datafeed_separator.
			    SKU_CODE.$datafeed_separator.
			    EAN_CODE.$datafeed_separator.
			    SHIPPING_TIME.$datafeed_separator.
				COLOR.$datafeed_separator.
				SIZE.$datafeed_separator.
			    IMAGE1.$datafeed_separator.
			    IMAGE2.$datafeed_separator.
			    IMAGE3.$datafeed_separator.
			    IMAGE4.$datafeed_separator.
			    IMAGE5.$datafeed_separator.
			    CUSTOM_PARAM1.$datafeed_separator.
			    CUSTOM_PARAM2.$datafeed_separator.
			    CUSTOM_PARAM3.$datafeed_separator.
			    CUSTOM_PARAM4.$datafeed_separator.
			    CUSTOM_PARAM5.$datafeed_separator.
				PROD_TYPE.$datafeed_separator.
				PARENT_ID.$datafeed_separator.
				ISSPECIALPRICE.$datafeed_separator.
				PUBLISHED.$datafeed_separator.
				CUSTOM_ID.$datafeed_separator);

		if($pcheck=="on"){
			for($i=0;$i<=count($params)+15;$i++){
                            $linePrinter->print_line("Param$i".$datafeed_separator);
			}
                    $linePrinter->print_line($endRecord);
		}else{
                    $linePrinter->print_line("params".$endRecord);
		}
    }

    function PrintListingClosing() {
        if(isDebugEnabled()){
            echo "</tbody></table>";
        }
    }

    function PrintListingRow($productRow,
                             $attributeArray,
                             $datafeed_separator,
                             $params,
                             $descLenght,
                             $cleanMode,
                             $sslForcer,
                             $xmlw,
                             $color)
    {

        $cleaner = new HtmlCleaner($cleanMode, $descLenght);
        if ($productRow[ORIGINAL_PRODUCT_PRICE] == 0) $productRow[ORIGINAL_PRODUCT_PRICE] = "";
        if ($productRow[PRODUCT_PRICE] == 0) $productRow[PRODUCT_PRICE] = "";
        $productName = $cleaner->cleanHtmlWithLength($productRow[PRODUCT_NAME], 355);
        $brand = $cleaner->cleanHtml($productRow[BRAND]);
        $shortDescription = $cleaner->cleanHtml($productRow[SHORT_PRODUCT_DESCRIPTION]);
        $productDescription = $cleaner->cleanHtml($productRow[PRODUCT_DESCRIPTION]);
        $originalProductPrice = round(floatval($productRow[ORIGINAL_PRODUCT_PRICE]), 2);
        $productPrice = round(floatval($productRow[PRODUCT_PRICE]), 2);
        $productId = $productRow[PRODUCT_ID];
        $productURL = $this->fixUrl($productRow[PRODUCT_URL], $sslForcer);
        $availability = $productRow[AVAILABILITY];
        $quantity = $productRow[NUM_AVAILABILITY];
        $normalizedCategory = $this->NormalizedCategory($productRow[CATEGORIES],
                                                        $datafeed_separator);
        $imageURL = $this->fixUrl($productRow[IMAGE_URL], $sslForcer);
        $shipping_cost = $productRow[SHIPPING_COST];
        $weight = $productRow[WEIGHT];
        $sku = $productRow[SKU_CODE];
        $ean = $productRow[EAN_CODE];
        $shippingTime = $productRow[SHIPPING_TIME];
        $productColor = $productRow[COLOR];
        $size = $productRow[SIZE];
        $image1 = $this->fixUrl($productRow[IMAGE1], $sslForcer);
        $image2 = $this->fixUrl($productRow[IMAGE2], $sslForcer);
        $image3 = $this->fixUrl($productRow[IMAGE3], $sslForcer);
        $image4 = $this->fixUrl($productRow[IMAGE4], $sslForcer);
        $image5 = $this->fixUrl($productRow[IMAGE5], $sslForcer);
        $customParam1 = $productRow[CUSTOM_PARAM1];
        $customParam2 = $productRow[CUSTOM_PARAM2];
        $customParam3 = $productRow[CUSTOM_PARAM3];
        $customParam4 = $productRow[CUSTOM_PARAM4];
        $customParam5 = $productRow[CUSTOM_PARAM5];
        $parentId = $productRow[PARENT_ID];
        $customId = $productRow[CUSTOM_ID];

        $items = array(
            array('element'=> "ProductName", 'value' => $productName),
            array('element'=> "Brand", 'value' => $brand),
            array('element'=> "Short_ProductDescription", 'value' => $shortDescription),
            array('element'=> "ProductDescription", 'value' => $productDescription),
            array('element'=> "Original_ProductPrice", 'value' => $originalProductPrice),
            array('element'=> "ProductPrice", 'value' => $productPrice),
            array('element'=> "ProductId", 'value' => $productId),
            array('element'=> "ProductURL", 'value' => $productURL),
            array('element'=> "Availability", 'value' => $availability),
            array('element'=> "Num_Availability", 'value' => $quantity),
            array('element'=> "Categories", 'value' => $normalizedCategory),
            array('element'=> "ImageURL", 'value' => $imageURL),
            array('element'=> "ShippingCost", 'value' => $shipping_cost),
            array('element'=> "Weight", 'value' => $weight),
            array('element'=> "SKU", 'value' => $sku),
            array('element'=> "EAN", 'value' => $ean),
            array('element'=> "ShippingTime", 'value' => $shippingTime),
            array('element'=> "Color", 'value' => $productColor),
            array('element'=> "Size", 'value' => $size),
            array('element'=> "Image1", 'value' => $image1),
            array('element'=> "Image2", 'value' => $image2),
            array('element'=> "Image3", 'value' => $image3),
            array('element'=> "Image4", 'value' => $image4),
            array('element'=> "Image5", 'value' => $image5),
            array('element'=> "CustomParam1", 'value' => $customParam1),
            array('element'=> "CustomParam2", 'value' => $customParam2),
            array('element'=> "CustomParam3", 'value' => $customParam3),
            array('element'=> "CustomParam4", 'value' => $customParam4),
            array('element'=> "CustomParam5", 'value' => $customParam5),
            array('element'=> false, 'value' => $productRow[PROD_TYPE]),
            array('element'=> "Parent_ID", 'value' => $parentId),
            array('element'=> false, 'value' => $productRow[ISSPECIALPRICE]),
            array('element'=> false, 'value' => $productRow[PUBLISHED]),
            array('element'=> "Custom_ID", 'value' => $customId)
        );


        $offerPrinter = $this->makeOfferPrinter($xmlw, $cleaner, $datafeed_separator, $color);
        return $offerPrinter->printOffer($items, $params, $attributeArray, $color);
    }

    function createListingPrinter()
    {
        if(isDebugEnabled()) {
            return new HtmlListingPrinter($this->escaper);
        }
        else
        {
            return new CSVListingPrinter();
        }
    }

/*****************************************************/
/********Find & Replace HTTP or HTTPS ****************/
/*****************************************************/
    function fixUrl($url,$ssl){

      if(strpos($url, 'https://') === false){
  		  if(strpos($url, 'http://') === false){
  			  $url='http://'.$url;
          }
  		}
      if($ssl=="on"){
  		  $url=str_replace ('http://','https://',$url);
      }

	  $url=($url=='http://'||$url=='https://') ? "" : $url;
  		return $url;
    }

    /**
     * @param $xmlw
     * @param HtmlCleaner $cleaner
     * @param $datafeed_separator
     * @return TablePrinter|XmlOfferPrinter
     */
    public function makeOfferPrinter($xmlw, $cleaner, $datafeed_separator, $color)
    {
        $myViewMode = new MyViewMode();
        if ($myViewMode->willPrintXML()) {
            $offerPrinter = new XmlOfferPrinter($xmlw, $cleaner);
        } else {
            $separators = $myViewMode->makeSeparators($datafeed_separator, $color);
            $offerPrinter = new TablePrinter($separators, $this->createListingPrinter());
        }
        return $offerPrinter;
    }

}

function emptyProd()
{
    return [
        PRODUCT_NAME => "",
        BRAND => "",
        SHORT_PRODUCT_DESCRIPTION => "",
        PRODUCT_DESCRIPTION => "",
        ORIGINAL_PRODUCT_PRICE => "",
        PRODUCT_PRICE => "",
        PRODUCT_ID => "",
        PRODUCT_URL => "",
        AVAILABILITY => "",
        NUM_AVAILABILITY => "",
        CATEGORIES => "",
        IMAGE_URL => "",
        SHIPPING_COST => "",
        WEIGHT => "",
        SKU_CODE => "",
        EAN_CODE => "",
        SHIPPING_TIME => "",
        COLOR => "",
        SIZE => "",
        IMAGE1 => "",
        IMAGE2 => "",
        IMAGE3 => "",
        IMAGE4 => "",
        IMAGE5 => "",
        CUSTOM_PARAM1 => "",
        CUSTOM_PARAM2 => "",
        CUSTOM_PARAM3 => "",
        CUSTOM_PARAM4 => "",
        CUSTOM_PARAM5 => "",
        PROD_TYPE => "",
        PARENT_ID => "",
        CUSTOM_ID => "",
        ISSPECIALPRICE => "",
        PUBLISHED => "",
    ];
}

class InfoTable
{
    /**
     * @param $platformName
     * @param $debugIsEnabled
     * @param $ini_values
     * @param array $headersLines
     * @return array
     */
    function drawInfoTable($platformName, $debugIsEnabled, $ini_values, $ini_results, $headersLines)
    {
        $lines = [];
        if ($debugIsEnabled) {
            $lines[] = "<h2>Script: " . $platformName . "</h2>";
            $lines[] = "<table>";
            $tableRows = array_map(function ($header) use ($ini_values, $ini_results) {
                switch ($header[0]) {
                    case 'header':
                        return $this->makeHeaderLine($header[1], $header[2]);
                    case 'ini-value':
                        return $this->printIniValueOverride($ini_values, $header[1], $ini_results);
                }
            }, $headersLines);
            $lines = array_merge($lines, $tableRows);

            $lines[] = "</table></p>";
        }
        return $lines;
    }

    function makeHeaderLine($text, $value)
    {
        return "<tr><td><b>$text:</b></td><td>" . $value . "</td><td></td>";
    }

    function printIniValueOverride($ini_values, $ini_param, $ini_results)
    {
        $line = "<tr><td><b>$ini_param:</b></td><td>" . $ini_values[$ini_param];
        if ($ini_results[$ini_param] == 'not_needed') {
            $line .= " -----> Override non necessario!</td>";
        } else if ($ini_results[$ini_param] === false) {
            $line .= " -----> Override fallito!</td>";
        } else {
            $line .= " -----> <u>Override riuscito!</u></td>";
        }
        return $line;
    }
}

function my_sanitize_table_prefix($string)
{
    return preg_replace("/[^a-zA-Z0-9_]/", "", $string);
}

function var_export_in_pre($tag, $value)
{
    echo "<pre><a name='$tag' href='#$tag'>$tag:<a/>\n";
    var_export($value);
    echo "</pre>";
}

function debug_print($value, $tag = "tardis")
{
    echo "<a name='$tag' href='#$tag'><pre>$tag</pre><a/>\n";
    echo "<pre>$tag\n";
    echo($value);
    echo "</pre>";
    return $value;
}

function debug_var_export($value, $tag = "tardis")
{
    if(array_fetch($_GET, 'dev', "n") == "y") {
        echo "<a name='$tag' href='#$tag'><pre>$tag</pre><a/>\n";
        echo "<pre>";
        echo "type: " .gettype($value) . "\n";
        if(gettype($value) === "object") {
            echo "class: ".get_class($value)."\n";
        }
        echo htmlentities(var_export($value, true));
        echo "</pre>";
    }
    return $value;
}

function checkTokenOrDie($subVersion)
{
    require_once '7pScriptCore'.$subVersion.'/tokens.php';
    $token = new Token($token_public, $token_secret);

    if (!$token->tokenEnabler($_GET)){
        die($token->dieMessage());
    }else{
        return $token->token_public;
    }
}

function doPhpInfoIfRequested()
{
    if (array_fetch($_GET, 'phpinfo', "off") == "on") {
        phpinfo();
        exit;
    }
}

function php_memory_string_to_bytes($size_str)
{
    switch (substr ($size_str, -1))
    {
        case 'M': case 'm': return (int)$size_str * 1048576;
        case 'K': case 'k': return (int)$size_str * 1024;
        case 'G': case 'g': return (int)$size_str * 1073741824;
        default: return $size_str;
    }
}
function set_ini_config($err) {
    $results = array();
    $results['mbstring.detect_order'] = ini_set('mbstring.detect_order', 'auto');
    if (ini_get('max_execution_time') < 14400) {
        $results['max_execution_time'] = ini_set('max_execution_time', 14400);
    } else {
        $results['max_execution_time'] = 'not_needed';
    }

    $memory = ini_get('memory_limit');
    $memory_bytes = php_memory_string_to_bytes($memory);
    if ($memory_bytes < 2048 * 1024 * 1024) {
        $results['memory_limit'] = ini_set('memory_limit', '2048M');
    } else {
        $results['memory_limit'] = 'not_needed';
    }

    $results['mysql.connect_timeout'] = ini_set('mysql.connect_timeout', '120');
    if ($err) {
        $results['error_reporting'] = ini_set('error_reporting', E_ALL);
        $results['display_errors'] = ini_set('display_errors', 1);
        $results['log_errors'] = ini_set("log_errors", 1);
    } else {
        $results['error_reporting'] = ini_set('error_reporting', "0");
        $results['display_errors'] = ini_set('display_errors', 0);
        $results['log_errors'] = ini_set("log_errors", 0);
    }

    return $results;
}

// this is separate from set_ini_config because it has to be done before headers are sent
// but it's better to do set_ini_config after loading platform files to avoid overwrites.
function disable_buffering() {
    ini_set('zlib.output_compression', 0);
    header('X-Accel-Buffering: no');
}

function array_fetch($array, $key, $default_value)
{
    if (array_key_exists($key, $array))
        return $array[$key];
    else
        return $default_value;
}

function array_fetch_with_default_key($array, $key, $default_key)
{
    if (array_key_exists($key, $array))
        return $array[$key];
    else
        return $array[$default_key];
}

/**
 * @param $exception Exception
 */
function displayException($exception) {
    echo "Uncaught exception: " , $exception->getMessage(), "\n";
    echo "<pre>";
    echo $exception->getTraceAsString();
    echo "</pre>";
}

class Separators
{
    public $startRecord;
    public $datafeed_separator;
    public $endRecord;

    public function __construct($startRecord, $datafeed_separator, $endRecord)
    {
        $this->startRecord = $startRecord;
        $this->datafeed_separator = $datafeed_separator;
        $this->endRecord = $endRecord;
    }
}

function makeSeparators($datafeed_separator, $debug_is_enabled, $color)
{
    if($debug_is_enabled){
        return new Separators("<tr style=\"background-color: $color\"><td>",
                              "</td><td>",
                              "</td></tr>" . PHP_EOL);
    } else {
        return new Separators("",
                              $datafeed_separator,
                              "<endrecord>\n");
    }
}

function readPrivateField($object, $class, $fieldName)
{
    $reflectionProperty = new \ReflectionProperty($class, $fieldName);
    $reflectionProperty->setAccessible(true);
    return $reflectionProperty->getValue($object);
}

class HtmlEscaper
{
    private $escapeAllowed;
    public function __construct($escapeAllowed)
    {
        $this->escapeAllowed = $escapeAllowed;
    }

    function escapeHtmlIfNeeded($value)
    {
        if($this->escapeAllowed && !is_null($value))
            return htmlspecialchars($value, ENT_COMPAT);
        else
            return $value;
    }
}

interface ValuePrinter
{
    function printValue($value, $color);
}

class HtmlListingPrinter implements ValuePrinter
{
    /** @var HtmlEscaper */
    private $escaper;
    public function __construct($escaper)
    {
        $this->escaper = $escaper;
    }

    function surroundWithStyle($value, $color)
    {
        return "<span style=\"background-color: $color\">$value</span>";
    }

    function printValue($value, $color)
    {
        $text = $this->escaper->escapeHtmlIfNeeded($value);
        if(str_starts_with_either($value,["http:", "https:"])){
            $sanitized =
                filter_var($value, FILTER_VALIDATE_URL);
            return $this->surroundWithStyle("<a href='$sanitized' target='_blank'>".$text .'</a>', $color);
        }else{
            return $this->surroundWithStyle($text, $color);
        }
    }
}

function str_starts_with_either($string, $needles)
{
    foreach($needles as $needle) {
        if(my_str_starts_with($string, $needle)) {
            return true;
        }
    }
    return false;
}
function my_str_starts_with($string, $needle)
{
    if (is_null($string)) return false;
    return strpos($string, $needle) === 0;
}


class CSVListingPrinter implements ValuePrinter
{
    function printValue($value, $color)
    {
        if (is_null($value) || $value == null) {
            return "";
        } else {
            return '"' . str_replace('"', '""', $value) . '"';
        }
    }
}

class ProductsIdsFilter
{
    /** @var bool */
    private $uniqueParams;
    public function __construct($uniqueParams)
    {
        $this->uniqueParams = $uniqueParams;
    }
    function filterProductsIds($productsIds)
    {
        if($this->uniqueParams=="on") {
            return array_values(array_unique($productsIds));
        } else {
            return $productsIds;
        }
    }
}

/**
 * @return array
 */
function parseMultipleValueParam($paramValue)
{
    if ($paramValue == "") {
        return [];
    } else if (is_array($paramValue)) {
        return $paramValue;
    } else {
        return [$paramValue];
    }
}
interface MyFlusher
{
    function do_ob_flush();
}
class RealFlusher implements MyFlusher
{
    function do_ob_flush() {
        if( ob_get_level() > 0 ) ob_flush();
        flush();
    }
}
interface MyPrinter
{
    function do_echo($line);
}
class RealPrinter implements MyPrinter
{
    function do_echo($line) { echo $line; }
}
class FlushingPrinter
{
    /**
     * @param $printer MyPrinter
     * @param $flusher MyFlusher
     */
    public $flusher;
    public $printer;
    public $allparams;
    function __construct($printer, $flusher, $allparams)
    {
        $this->printer = $printer;
        $this->flusher = $flusher;
        $this->allparams = $allparams;
    }

    function print_line($line){
        $this->printer->do_echo("$line");
        if(array_fetch($this->allparams, "flush", "off") == "on") {
            $this->flusher->do_ob_flush();
        }
    }
}

/**
 * @return FlushingPrinter
 */
function makeFlushingPrinter($allparams) {
    return new FlushingPrinter(new RealPrinter(), new RealFlusher(), $allparams);
}

interface HeaderWriter
{
    function addHeader($header);
}

/**
 * @param $coreFunctions CoreFunctions
 * @param $headerWriter HeaderWriter
 */
function writeScriptHeaders($coreFunctions, $headerWriter)
{
    $headers = headersFor($coreFunctions);
    foreach ($headers as $header) {
        $headerWriter->addHeader($header);
    }
}

function headersFor($coreFunction) {
    return array_merge(
        contentTypeHeader($coreFunction),
        startTimeHeader($coreFunction)
    );
}

function startTimeHeader($coreFunction)
{
    $date_rfc = date(DATE_RFC2822, $coreFunction->startTime());
    return ["X-Started-At: $date_rfc"];
}

function contentTypeHeader($coreFunction)
{
    if($coreFunction->willPrintHtml()) {
        return ['Content-type: text/html; charset=UTF-8'];
    }elseif($coreFunction->willPrintXML()){
        return ['Content-type: text/xml; charset=UTF-8'];
    }else{
        return ['Content-type: text/plain; charset=UTF-8'];
    }
}

class RealHeaderWriter implements HeaderWriter {
    function addHeader($header) {
        header($header);
    }
}

function isDebugEnabled(){
    return (new MyViewMode())->isDebugEnabled();
}

class MyViewMode
{
    /**
     * @return Separators
     */
    function makeSeparators($datafeed_separator, $color) {
        return makeSeparators($datafeed_separator, $this->isDebugEnabled(), $color);
    }

    function isDebugEnabled() {
        $debug = array_fetch($_GET, "debug", "no");
        if (in_array($debug, ['debugme', 'noprod', 'on', 'y'])){
            return true;
        }
        if (array_fetch($_GET, "dev", "no") == "y")
            return true;
        return false;
    }

    function merchantView(){
        if (isset($_GET['v']) && $_GET['v']=="1"){
            $_GET['debug']="debugme";
            return true;
        }
        return false;
    }

    function isDevelopmentView()
    {
        return (!$this->merchantView()) && $this->isDebugEnabled();
    }

    function DebugNoProdIsEnabled(){
        if (isset($_GET['debug']) && $_GET['debug']=="noprod"){
            return true;
        }
        return false;
    }

    function AdvancedDebugIsEnabled(){
        if (isset($_GET['dev'])){
            if($_GET['dev']=="y"){
                return true;
            }
        }
        return false;
    }

    function echo_in_debug($line)
    {
        if($this->isDevelopmentView()){
            echo $line;
        }
    }

    function willPrintXML() {
        if (isset($_GET['xml']) && ($_GET['xml']=="enable" || $_GET['xml']=="y" || $_GET['xml']=="xml" || $_GET['xml']=="on")){
            return true;
        }
        return false;
    }

}

$viewMode = new MyViewMode();

define('STANDARD_SHIPPING_COST', 999);

function stopHereIfNoProdMode()
{
    if((new MyViewMode())->DebugNoProdIsEnabled()) die();
}

class SleepSystemFunction
{
    function do_sleep($seconds) {
        sleep($seconds);
    }
}

class Sleeper
{
    /**
     * Sleeper constructor.
     * @param $allParams array
     * @param $sleepFunction SleepSystemFunction
     */
    function __construct($allParams, $sleepFunction)
    {
        $this->sleepFunction = $sleepFunction;
        $this->allParams = $allParams;
    }
    function sleepIfRequested() {
        $value = array_fetch($this->allParams, 'sleep','Off');
        if (intval($value) != 0) {
            $this->sleepFunction->do_sleep(intval($value));
        }
    }
}

/**
 * @param $values array
 * @return float|null
 */
function sensibleMin($values)
{
    if (empty($values)) return null;
    return min($values);
}

function makeHtmlTableRow($texts)
{
    $result = "<tr>";
    foreach ($texts as $text) {
        $result .= "<td>" . ((string) $text) . "</td>";
    }
    return $result . "</tr>";
}

function makeTable($title, $headers, $rows)
{
    $html = "";
    $html .= "<b>".htmlentities((string) $title) ."</b></br>";
    $html .= "<table style='border:1px solid black'>";
    $html .= "<thead style='border:1px solid black;'>" . PHP_EOL;
    $html .= "<tr>" . join("", array_map('makeHtmlTableHeaderTD', $headers))."</tr>";
    $html .= "</thead>" . PHP_EOL;
    $html .= "<tbody>" . PHP_EOL;
    foreach ($rows as $row) {
        $html .= makeHtmlTableRow($row) . PHP_EOL;
    }
    $html .= "</tbody>" . PHP_EOL;
    $html .= "</table>" . PHP_EOL;
    return $html;
}

function makeHtmlTableHeaderTD($header)
{
    return "<td><b>". htmlentities((string) $header) . "</b></td>";
}

function attribute_table($attribute_names) {
    $rows = array();
    foreach ($attribute_names as $attr) {
        $rows[] = array($attr, "<pre>" . str_replace(" ", "+", $attr) . "</pre>");
    }
    echo makeTable('ATTRIBUTES LIST',["Attribute Name", "Parametro"], $rows);
}


function print_hashtag_check() {
    echo "
    <script>
    var current_url = window.location.href;

    if (current_url.includes('#')) {
        var new_url = current_url.replace(/#/g, 'hashtag');

        document.write('Attenzione: il carattere \'#\' non è permesso negli url. <a href=' + new_url + ' target=\'_blank\' > Sostituisci con \'dfseparator=hashtag\' </a>');
    }
    </script>
    ";
}

function custom_id($product, $allParams) {
    $custom_id_fields = explode(",", $allParams['custom_id']);
    $custom_id = "";
    foreach ($custom_id_fields as $field) {
        if (isset($product[$field])) {
            $custom_id .= $product[$field];
        } else {
            $custom_id .= "[$field non esiste]";
        }
    }
    return $custom_id;
}

function attributes_excluded_from_name($allParams) {
    $raw = $allParams['exclude_from_name'];

    $placeholder = '{ESCAPED_COMMA}';
    $raw = str_replace('\,', $placeholder, $raw);
    $excl_attr = explode(',', $raw);
    $excl_attr = str_replace($placeholder, ',', $excl_attr);

    return $excl_attr;
}
