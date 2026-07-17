<?php
if (defined("DONT_RUN")) return;
// temporarily enable error reporting
ini_set('display_errors', 1); ini_set('error_reporting', E_ALL); ini_set("log_errors", 1);

function recuperaSubversion($file)
{
    return (count($subNomeFile = explode("_", basename($file, ".php"))) > 2) ? "_" . $subNomeFile[2] : "";
}

$subVersion = recuperaSubversion(__FILE__);
//Requiring CoreFunctions
require_once '7pScriptCore' . $subVersion . '/CoreFunctions.php';
require_once '7pScriptCore' . $subVersion . '/WooCommerceCoreFunctions.php';
$pToken = checkTokenOrDie($subVersion);

$xmlw = new XMLWriter();
$platform = new WooCommercePlatformParams();
$coreFunctions = new CoreFunctions(true);
$viewMode = makeViewMode();
if ($viewMode->isDebugEnabled()) $start_time = microtime(true);

disable_buffering();
writeScriptHeaders($coreFunctions, new RealHeaderWriter());
$allParams = $coreFunctions->paramsViaURL($_GET, $platform);

if ($viewMode->isDebugEnabled()) print_hashtag_check();

maybeDisableWordpressRedirect($allParams['stay'],
                              new WordpressHack(),
                              url_origin($_SERVER));

//require platform core files
$wp_load_path = determine_wp_load_path();
require_once $wp_load_path;

// call ini_set after wp-load.php, as wordpress can overwrite some settings.
$err = $allParams['err'] == 'on';
$ini_results = set_ini_config($err);

#####Declare Platform global Variables#######################################################
global $woocommerce;
#####Declare system Variables#######################################################
$platformName = 'Woocommerce Listing Script';
$git_revision = "b47289cee32b67c398310e4787f718ca4e4179c9";
$git_date = "2026-05-15 07:31:45 +0000";
$limit = 0;
$http_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : $_SERVER['SERVER_NAME'];
$baseUrl = get_permalink(woocommerce_get_page_id('shop'));
$mediaBaseUrl = $http_host . "/wp-content/uploads/";
$platformVersion = $woocommerce->version;

#####Print header informations######################################
if ($viewMode->isDebugEnabled()) PrintHeaderForDebugInformations($platformName, $baseUrl, $mediaBaseUrl, $platformVersion, $pToken, $git_revision, $git_date, $ini_results);                                

#####Parameter Table Printed######################################
$coreFunctions->printParamsTable($allParams);

###########Taxonomies extractor##############
$products = getProductsWC($allParams);

$taxonomyNames = [];
if ($viewMode->isDebugEnabled()) {
    $taxonomyNames = getFullAttributeNames($products);
    attribute_table($taxonomyNames);
}

stopHereIfNoProdMode();

if ($allParams["custom_id"]) {
    $custom_id_fields = explode(",", $allParams["custom_id"]);
}

$linePrinter = makeFlushingPrinter($allParams);
$coreFunctions->PrintListingHeader([], $allParams['dfseparator'], $xmlw, $allParams['params'], $linePrinter);

if($allParams['dump_products_ids'] == "on")
{
    var_export_in_pre("products_ids", extractIDsFromProductList($products));
}

$combinationsAreOpen = ($allParams['combinations'] == "on" || $allParams['combinations'] == "tp");

foreach ($products as $product) {
    if (!$product) continue;
        
    if ($combinationsAreOpen && ($product->get_type() == "variable")) {
        $specific_variations = [];
        $any_variations = [];

        foreach ($product->get_children() as $variation_id) {
            $variation = wc_get_product($variation_id);
            if (!$variation) continue;
            if (in_array('', $variation->get_variation_attributes(), true)) {
                $any_variations[] = $variation;
            } else {
                $specific_variations[] = $variation;
            }
        }

        foreach ($specific_variations as $variation) {
            $specific_attrs = $variation->get_variation_attributes();
            $matching_any = null;
            foreach ($any_variations as $any_var) {
                $matches = true;
                foreach ($any_var->get_variation_attributes() as $attr => $value) {
                    if ($value !== '' && $specific_attrs[$attr] !== $value) {
                        $matches = false;
                        break;
                    }
                }
                if ($matches && (!$matching_any || $any_var->get_id() > $matching_any->get_id())) {
                    $matching_any = $any_var;
                }
            }

            $variation_has_price = $variation->get_price() !== '';

            if (!$variation_has_price) {
                if (!$matching_any || $matching_any->get_price() === '') continue;
                $price_source = $matching_any;
            } elseif ($matching_any && $matching_any->get_id() > $variation->get_id()) {
                $price_source = $matching_any;
            } else {
                $price_source = null;
            }

            printProductOrVariation($allParams, $coreFunctions, $variation, $taxonomyNames, $xmlw, $linePrinter, $product, $price_source);
            $limit++;
            if ($allParams['limit'] > 0 && $limit >= $allParams['limit']) break;
        }

    } else {
        printProductOrVariation($allParams, $coreFunctions, $product, $taxonomyNames, $xmlw, $linePrinter, null);
        $limit++;
        if ($allParams['limit'] > 0 && $limit >= $allParams['limit']) break;
    }
}

$coreFunctions->PrintListingClosing();

if ($viewMode->willPrintXML()) {
    $xmlw->endDocument();
    echo $xmlw->outputMemory();
}

if ($viewMode->isDebugEnabled()) {
    $end_time = microtime(true);
    $time = number_format($end_time - $start_time,2);
    echo "<p>Lo script ha concluso correttamente l'esecuzione.</p>";
    echo "<p>Tempo di esecuzione: $time s</p>";
}