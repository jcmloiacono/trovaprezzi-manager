<?php
/* 7 Pixel E-commerce base core library */

class WooCommercePlatformParams implements PlatformParams
{
	function platformSpecificParams($getArray, $core){
		$allParams['combinations'] =    $core->ParseAcceptedValues($getArray, 'combinations',array("on", "off", "tp"),'off');
		$allParams['ean_code'] = 	    $core->ParseTextParameterStripTags($getArray, 'ean_code' );
		$allParams['brand_code'] = 	    $core->ParseTextParameterStripTags($getArray, 'brand_code');
		$allParams['size_code'] = 	    $core->ParseArrayTextParameterStripTags($getArray, 'size_code');
		$allParams['tpavailability'] =  $core->ParseAcceptedValues($getArray, 'tpavailability',array("on", "off"),'off');
        $allParams['category_mode'] =   $core->ParseNumericParameter($getArray, 'category_mode',1);
		$allParams['name_mode'] =       $core->ParseAcceptedValues($getArray, 'name_mode',array("TP", "KV"),'KV');
        $allParams['stay'] =            $core->ParseAcceptedValues($getArray, 'stay',array("on","off","echo"), "off");
        $allParams['unselectionvalue'] = 	$core->ParseTextParameterStripTags($getArray, 'unselectionvalue', 'pubblicato');
        $allParams['selectionvalue'] = 	$core->ParseTextParameterStripTags($getArray, 'selectionvalue', 'pubblicato');
		return $allParams;
	}
}

/*****************************************************/
/****** Set the prod array****************************/
/*Return: $PRODUCT_INFO array*************************/
/**
 * @param WC_Product|false $product
 */
function getProductDetailsWooCommerce($product, $attributes, $allParams, $parent_product, $price_source = null)
{
    $combinations = $allParams['combinations'];
    $nameMode = $allParams['name_mode'];
    $productInfo = emptyProd();

    switch ($product->get_type()){
        case "variation" :
            $wrapper = new VariationPostWrapper($product, $parent_product);
            $parent = $wrapper->parentProduct();
            if(!$parent) return;
            break;
        default:		//simple Prod
            $wrapper = new ProductPostWrapper($product);
    }
    if(! is_selected($product, $parent_product, $allParams))
        return false;
    $productInfo[PRODUCT_ID] = $wrapper->id($combinations);
    $productInfo[PRODUCT_NAME] = $wrapper->name($allParams);
    $productInfo[PRODUCT_DESCRIPTION] = $wrapper->description();
    $productInfo[SHORT_PRODUCT_DESCRIPTION] = $wrapper->shortDescription();
    $productInfo[BRAND] = $wrapper->brand($allParams['brand_code']);
    $productInfo[PRODUCT_URL] = $wrapper->productURL();
    list($regularPrice, $finalPrice, $chosenProduct) = getPricesFor($product, $price_source);
    $productInfo[ORIGINAL_PRODUCT_PRICE]= $regularPrice;
    $productInfo[PRODUCT_PRICE] = $finalPrice;
    $productInfo[CATEGORIES] = $wrapper->category($allParams['category_mode']);
    $stockStatus = $product->get_stock_status();
    $productInfo[AVAILABILITY] = availability($stockStatus);
    $productInfo[NUM_AVAILABILITY] = $wrapper->quantity();
    $productInfo[SKU_CODE] = join(", ",
        fetchCodesInFamilyOf($product,
            [
                new SKUCodeExtractor()
            ],
            $allParams));
    $productInfo[EAN_CODE] = join(", ",
        fetchCodesInFamilyOf($product,
            [
                new ProductAttributeEANExtractor($allParams['ean_code']),
                new CastorinaGTINExtractor(),
                new BolingerGTINExtractor(),
                new YITHGoogleProductFeedPluginGTINExtractor(),
            ],
            $allParams));
    $productInfo[IMAGE_URL] = $wrapper->imageUrl();
    $productInfo[WEIGHT] = extractWeight($chosenProduct);
    $ArrayAttributeList = $wrapper->attributeList($attributes, $nameMode);
    $sizeCodes = parseMultipleValueParam($allParams['size_code']);
    $colorCode = getColorCodes($allParams);
    $variationsColors = fetchCodesInFamilyOf($product,
        [
            new AttributeCodeExtractor(parseMultipleValueParam($colorCode))
        ],
        $allParams);
    $variationsSizes = fetchCodesInFamilyOf($product,
            [
                new AttributeCodeExtractor($sizeCodes)
            ],
            $allParams);
    $productColor = getProductColor($product, $colorCode);

    if ($productColor == null)
        $productColor = ""; 
    $productSize = getProductSize($sizeCodes, $product);
    $productInfo[COLOR] = summarizeVariations($variationsColors, $productColor, " ");
    $productInfo[SIZE] = summarizeVariations($variationsSizes, $productSize, ',');
    $productInfo[SHIPPING_COST] = STANDARD_SHIPPING_COST;
    $productInfo[PUBLISHED]= published_field($product, $parent_product, $allParams);
    $productInfo[ISSPECIALPRICE]= '/';
    $productInfo['pa_attributes'] = $ArrayAttributeList;
    $productInfo[SHIPPING_TIME]= $allParams['ship_time'];
    $productInfo[PROD_TYPE] = $product->get_type();
    
    if ($parent_product) {
        $productInfo[PARENT_ID] = $parent_product->get_id();
    } else {
        $productInfo[PARENT_ID] = $wrapper->id($combinations);
    }
    
    return $productInfo;
}

function getProductColor($prod, $ColorCode){
    foreach($ColorCode as $singleColorCode) {
        $color = $prod->get_attribute($singleColorCode);
        if ($color != "") return $color;
    }
    return "";
}

function getColorCodes($allParams) {
    return ["pa_color", "pa_colore", $allParams['color_code']];
}

/**
 * @param array $sizeCodes
 * @return string|false
 */
function getProductSize($sizeCodes, $product)
{
    $returnSizes = '';
    foreach ($sizeCodes as $sizeCode) {
        $currentSizes = getGenericAttribute($sizeCode, $product);
        $separator = getSizeSeparator($returnSizes, $currentSizes);
        $returnSizes = $returnSizes.$separator.$currentSizes;
    }
    return $returnSizes;
}

/**
 * @param string $result
 * @param mixed $current_size
 * @return string
 */
function getSizeSeparator(string $result, string $current_size): string
{
    $separator = ',';
    if ($result == '' or $current_size == '' or $current_size == false) $separator = '';
    return $separator;
}

function summarizeVariations($variationsValues, $variantValue, $separator)
{
    $nonEmptyValues = array_filter($variationsValues);
    $uniqueValues = array_unique($nonEmptyValues);
    if(empty($uniqueValues)) return $variantValue;
    return join($separator, $uniqueValues);
}

/**
 * @param WC_Product $product
 */
function fetchCodesInFamilyOf($product, $codesExtractors, $allParams)
{
    $collector = new CodesCollector(new CodesExtractors($codesExtractors));

    $collector->collectCodesFromProduct($product);

    $children = $product->get_children();
    foreach ($children as $childId) {
        $child = wc_get_product($childId);
        if ($child) {
            $availability = availability($child->get_stock_status());
            $quantity = $child->get_stock_quantity();
            if (!shouldSkipNonEmptyProduct($allParams, $availability, $quantity)) {
                $collector->collectCodesFromProduct($child);
            }
        }
    }

    return $collector->collected;
}


class CodesCollector
{
    public $collected;
    /** @var CodesExtractors */
    private $extractor;

    /**
     * @param CodesExtractors $extractor
     */
    function __construct($extractor)
    {
        $this->collected = [];
        $this->extractor = $extractor;
    }

    /**
     * @param WC_Product $product
     */
    function collectCodesFromProduct($product)
    {
        $values = $this->extractor->extractAllCodesFrom($product);

        $this->collected = array_unique(array_merge($this->collected,
                                                    array_filter($values)));
    }

}

/*****************************************************/
/****** Get other images *****************************/
/*Return: $image_link ********************************/
function getOtherImages($product){

    $image_link=array();
    $attachment_ids = $product->get_gallery_attachment_ids();
    foreach( $attachment_ids as $attachment_id ) {
        $image_link[] = wp_get_attachment_url( $attachment_id );
    }
    return $image_link;
}

/*****************************************************/
/****** Set the TP FIlter for Selection=**************/
/*Return: $tp Value***********************************/
function trovaprezziFiltering($tpp, $prod){
    if($tpp=="") return;
    $tp = $prod->get_attribute($tpp);
    if ($tp == null) $tp = "";
    return $tp;
}

interface Dummy_WC_Product
{
    function get_attribute($attribute);
    function get_meta($key);
    function get_type();
}

class CodesExtractors
{
    private $extractors;

    /**
     * @param array $extractors
     */
    function __construct($extractors)
    {
        $this->extractors = $extractors;
    }

    /**
     * @param WC_Product $product
     * @return array
     */
    function extractAllCodesFrom($product)
    {
        $values = [];
        /** @var CodeExtractor $extractor */
        foreach($this->extractors as $extractor) {
            $codes = $extractor->extractCodesFrom($product);
            $values = array_merge($values, $codes);
        }

        return array_unique($values);
    }

}

interface CodeExtractor
{
    /**
     * @param $product
     * @return array
     */
    function extractCodesFrom($product);
}

abstract class SingleCodeExtractor implements CodeExtractor
{
    /**
     * @param $product
     * @return array
     */
    function extractCodesFrom($product)
    {
        $code = $this->extractSingleCode($product);
        if($code) return [$code];
        return [];
    }

    /**
     * @param $product
     * @return string|false
     */
    abstract function extractSingleCode($product);
}

class SKUCodeExtractor extends SingleCodeExtractor
{
    public function extractSingleCode($product)
    {
        return $product->get_sku();
    }
}

class AttributeCodeExtractor implements CodeExtractor
{
    private $attributeCodeParams;

    public function __construct($attributeCodeParams)
    {
        $this->attributeCodeParams = $attributeCodeParams;
    }

    public function extractCodesFrom($product)
    {
        $codes = [];
        if($product->get_type() == 'variation') {
            foreach ($this->attributeCodeParams as $attributeCodeParam) {
                $currentAttribute = $product->get_attribute($attributeCodeParam);
                if ($currentAttribute) $codes[] = $currentAttribute;
            }
        }
        return $codes;
    }
}

class ProductAttributeEANExtractor extends SingleCodeExtractor
{
    private $eanCodeParam;

    public function __construct($eanCodeParam)
    {
        $this->eanCodeParam = $eanCodeParam;
    }

    function extractSingleCode($product)
    {
        if (isset($this->eanCodeParam) && $this->eanCodeParam != "") {
            return $product->get_attribute($this->eanCodeParam);
        } else if (method_exists($product, 'get_global_unique_id')) {
            return $product->get_global_unique_id();
        } else {
            $ean_rom_meta = $product->get_meta( '_global_unique_id' );
            if ($ean_rom_meta) {
                return $ean_rom_meta;
            } else {
                return false;
            }
        }
    }

}

class YITHGoogleProductFeedPluginGTINExtractor extends SingleCodeExtractor
{
    function extractSingleCode($product)
    {
        if(!function_exists('yit_get_prop')) return false;
        $product_information = yit_get_prop($product, 'yith_wcgpf_product_feed_configuration', true);
        if($product_information == "") return false;
        if(!array_key_exists('gtin', $product_information)) return false;
        if($product_information['gtin']=="") return false;
        return $product_information['gtin'];
    }
}

class BolingerGTINExtractor extends SingleCodeExtractor
{
    function extractSingleCode($product)
    {
        return get_post_meta($product->get_id(), 'hwp_product_gtin', 1 );
    }
}

class CastorinaGTINExtractor extends SingleCodeExtractor
{
    /**
     * @param WC_Product $product
     * @return string|false
     */
    function extractSingleCode($product)
    {
        return $product->get_meta("_wpm_gtin_code");
    }
}

/**
 * @param int $productId
 * @return float|false
 */
function extractWeight($productId)
{
    $product = wc_get_product($productId);
    $weightUnit = strtolower(get_option('woocommerce_weight_unit'));
    return convertWeight($product->get_weight(), $weightUnit);
}

function getProductSKU($productData) {
    return (isset($productData["_sku"][0])) ? $productData["_sku"][0] : "";
}
/*****************************************************/
/****** Get the Category in 2 ways *******************/
/*Return: $cat_name***********************************/
function getCategory($id, $categoryMode){
    // Get category
    $terms = wp_get_object_terms( $id, 'product_cat' );

    $cat_name = "";

    switch($categoryMode){
        case 2:
            foreach ($terms as $term) {
                //prende tutte le catwegorie "selezionate" nel pannello admin, a prescindere dall'albero
                $cat_name.=$term->name.";";
                //print_r($terms);
            }
            break;
        case 1:	//prende le categorie "selezionate" nel pannello admin, creandone l'albero
            // Init max cat parents
            $max_parents = -1;
            foreach ($terms as $term) {
                $this_cat_name = "";

                $parents = array();
                $parent = $term->parent;

                while ($parent) {
                    $parents[] = $parent;
                    $new_parent = get_term_by( 'id', $parent, 'product_cat');
                    $parent = $new_parent->parent;

                }

                // Display cat with max parents
                if (count($parents) > $max_parents) {
                    $max_parents = count($parents);

                    if(!empty($parents)) {
                        $parents = array_reverse($parents);
                        foreach ($parents as $parent) {
                            $item = get_term_by( 'id', $parent, 'product_cat');
                            $this_cat_name = $this_cat_name . $item->name . ";";
                        }
                    }
                    $cat_name = $this_cat_name . $term->name;
                }

            }
            break;
    }

    if(substr($cat_name,-1)==";") $cat_name=substr($cat_name,0,-1);

    return $cat_name;
}

/**
 * @param WC_Product $product
 * @return array
 */
function getPricesFor($product, $price_source = null) {
    $productType = $product->get_type();
    $productId = $product->get_id();
    if($productType == 'variable') {
        $variable = new WC_Product_Variable($productId);
        $prices = $variable->get_variation_prices(false);
        list($productChoosen, $finalPriceExcludingTax) =
            sensibleMinWithId($prices['sale_price'], [$productId, $product->get_price()]);
        $regularPriceExcludingTax = getRegularPriceForVariation($productChoosen, $prices);
    } else {
        $priceProduct = $price_source ?? wc_get_product($productId);
        $regularPriceExcludingTax = $priceProduct->get_regular_price();
        $finalPriceExcludingTax = $priceProduct->get_price();
        $productChoosen = $productId;
    }

    $regularPrice = wc_get_price_including_tax($product, [
        'price'=>$regularPriceExcludingTax]);
    $finalPrice = wc_get_price_including_tax($product, [
        'price'=>$finalPriceExcludingTax]);
    return [$regularPrice, $finalPrice, $productChoosen];
}

function sensibleMinWithId($values, $default_value) {
    if ($values) {
        $minimun = min($values);
        if ($minimun) return [array_search($minimun, $values), $minimun];
    }
    return $default_value;
}

function getRegularPriceForVariation($variationId, $prices)
{
    if ($variationId && $prices) {
        if (array_key_exists('regular_price', $prices) &&
            array_key_exists($variationId, $prices['regular_price'])) {
            return $prices['regular_price'][$variationId];
        }
    }

    return 0;
}

/**
 * @param $coreFunctions CoreFunctions
 * @param $PRODUCT array
 * @param $allParams array
 * @return bool
 */
function shouldSkipProduct($PRODUCT, $allParams) {
    if ($PRODUCT === false) return true;

    return shouldSkipNonEmptyProduct($allParams, $PRODUCT[AVAILABILITY], $PRODUCT[NUM_AVAILABILITY]);
}

function shouldSkipNonEmptyProduct($allParams, $availability, $quantity) {
    if ($allParams['tpavailability'] == "on") {
        if ($availability != "Disponibile") return true;

        return false;
    }
    if ($allParams['only_available'] == "on" && $quantity == 0)
        return true;

    return false;

}
class ProductPostWrapper
{
    public $product;
    function __construct($product)
    {
        $this->product = $product;
    }
    function id($_combinations)
    {
        return $this->product->get_id();
    }
    function name($allParams)
    {
        return $this->product->get_name();
    }
    function brand($brandCode)
    {
        return GetProductBrandViaParam($brandCode, $this->product);
    }
    function description()
    {
        return $this->product->get_description();
    }
    function shortDescription()
    {
        return $this->product->get_short_description();
    }
    function productURL()
    {
        return $this->product->get_permalink();
    }
    function category($categoryMode)
    {
        return getCategory($this->product->get_id(), $categoryMode);
    }
    function imageUrl()
    {
        if( array_fetch($_GET, 'spioni', "off") == "on") {
            $attachment_ids = $this->product->get_gallery_image_ids();

            foreach( $attachment_ids as $attachment_id ) {
                debug_var_export(wp_get_attachment_url( $attachment_id ));
            }
        }
        $thumbId = get_post_thumbnail_id($this->product->get_id());
        return imageUrlFromThumbId($thumbId);
    }
    function quantity()
    {
        if ($this->product->get_stock_status() == "instock"){
            $productQuantity = $this->product->get_stock_quantity();
            if ($productQuantity > 0) {
                return $productQuantity;
            } else {
                return $this->sumOfChildrenQuantities();
            }
        }else{
            return 0;
        }
    }

    function sumOfChildrenQuantities() {
        $children = $this->product->get_children();
        $quantity = 0;
        foreach ($children as $childId) {
            $child = wc_get_product($childId);
            if ($child) {
                $childQuantity = $child->get_stock_quantity();
                if ($childQuantity > 0) {
                    $quantity = $quantity + $childQuantity;
                }
            }
        }

        return $quantity;
    }

    function attributeList($attributes, $_name_mode)
    {
        //Attribute list to print (in this case, comb=off, so it is an empty array
        $ArrayAttributeList= array();
        foreach ($attributes as $att){
            $attvalue=getGenericAttribute($att,$this->product);
            $ArrayAttributeList[]=str_replace('pa_','',$att).": ".$attvalue;
        }
        return $ArrayAttributeList;
    }
}
class VariationPostWrapper
{
    public $product;
    public $parent_product;
    function __construct($product, $parent_product)
    {
        $this->product = $product;
        $this->parent_product = $parent_product;
    }
    function parentProduct()
    {
        return $this->parent_product;
    }
    function product()
    {
        return $this->product;
    }
    function parentId()
    {
        return $this->parent_product->get_id();
    }

    function postId()
    {
        return $this->product->get_id();
    }
    function id($combinations)
    {
        if($combinations=="on"){
            return $this->parentId()."_".$this->postId();
        }elseif($combinations=="tp"){
            return $this->parentId();
        }
        return "";
    }
    function description()
    {
        return $this->parent_product->get_description();
    }
    function shortDescription()
    {
        return $this->parent_product->get_short_description();
    }
    function labels()
    {
        $variationAttributes = $this->product()->get_variation_attributes(false);
        $label = [];
        foreach( $variationAttributes as $taxonomy => $value){
            $label[] = str_replace('pa_','', $taxonomy) . ': ' .$value;
        }
        return $label;
    }
    function name($allParams)
    {
        $basename = get_the_title($this->parentId());

        $excluded_atts = attributes_excluded_from_name($allParams);
        $exclude_all = in_array('ALL', $excluded_atts);

        foreach ($this->product()->get_variation_attributes($with_prefix=false) as $attr_code => $attr_value) {
            if (!$exclude_all && !in_array($attr_code, $excluded_atts)) {
                $basename .= ', ' . $attr_value;
            }
        }

        return $basename;
    }

    function attributeList($attributes, $name_mode)
    {
        $label = $this->labels();
        if(count($label)>0 && $name_mode=="KV") {
            return $label;
        }
        return [];
    }
    function quantity()
    {
        $child_quantity = $this->product()->get_stock_quantity();
        if($child_quantity===null) {
            $quantity = $this->parentProduct()->get_stock_quantity();
        } else {
            $quantity = $child_quantity;
        }
        if ($child_quantity === null)
            return 0;
        else return round($quantity,0);
    }
    function imageUrl()
    {
        $childThumbId = get_post_thumbnail_id($this->postId());
        if ($childThumbId) $thumbId = $childThumbId;
            else $thumbId = get_post_thumbnail_id($this->parentId());

        return imageUrlFromThumbId($thumbId);
    }
    function brand($brandCode)
    {
        $productBrand = GetProductBrandViaParam($brandCode, $this->product());
        if($productBrand!="")
            return $productBrand;
        return GetProductBrandViaParam($brandCode, $this->parentProduct());
    }
    function productURL()
    {
        return get_permalink($this->postId());
    }
    function category($categoryMode)
    {
        return getCategory($this->parentId(), $categoryMode);
    }
}

function availability($stockStatus)
{
    if ($stockStatus == "instock") {
        return "Disponibile";
    }
    return "Non Disponibile";
}

function imageUrlFromThumbId($thumbId)
{
    $img_url_arr = wp_get_attachment_image_src($thumbId, "large");
    return pickFirst($img_url_arr);
}

function pickFirst($img_url_arr)
{
    if ($img_url_arr === false) return "";
    return strval($img_url_arr[0]);
}

/**
 * @param $weight
 * @param $weightUnit
 * @return float|false
 */
function convertWeight($weight, $weightUnit) {
    if (!is_numeric($weight)) {
        return $weight;
    }
    
    if ($weightUnit == 'g') {
        return $weight * 0.001;
    }
    if ($weightUnit == 'lbs') {
        return $weight * 0.4535;
    }
    return $weight;
}


function getGenericAttribute($attribute, $prod){
    if($attribute=="") return null;
    $result = $prod->get_attribute($attribute);
    return $result;
}

/*****************************************************/
/****** Set the BRAND Code to print*******************/
/*Return: $brand Value********************************/
function GetProductBrandViaParam($brandCode, $prod){
    if($brandCode=="") return;
    $brand = $prod->get_attribute($brandCode);
    if ($brand == null) $brand = "";
    return $brand;
}

function is_selected($product, $parent_product, $allParams) {
    if ($allParams['selection']) {
        $attr = $allParams['selection'];
        $value = $allParams['selectionvalue'];
        return match_attribute_with_parent($product, $parent_product, $attr, $value);
    } elseif ($allParams['unselection']) {
        $attr = $allParams['unselection'];
        $value = $allParams['unselectionvalue'];
        return ! match_attribute_with_parent($product, $parent_product, $attr, $value);
    } else {
        return true;
    }
}

// controlla se un prodotto ha un attributo.
// Per le varianti, usa il valore dell'attributo del prodotto padre, se è impostato,
// ma solo se l'attributo del padre non è "usato nelle variazioni".
// Se è "usato nelle variazioni", vuol dire che ogni variante può avere un valore diverso,
// quindi rispetta i valori sulle varianti.
function match_attribute_with_parent($product, $parent_product, $attr_key, $attr_value) {
    $name     = ltrim($attr_key, 'pa_');
    $prefixed = 'pa_' . $name;
    $keys     = [$name, $prefixed];

    if ($parent_product) {
        $parent_attrs = $parent_product->get_attributes();
        foreach ($keys as $key) {
            if (isset($parent_attrs[$key])) {
                $parent_val = $parent_product->get_attribute($key);
                $used_in_variations = !$parent_attrs[$key]->get_variation();
                if ($used_in_variations && $parent_val == $attr_value) {
                    return true;
                }
            }
        }
    }

    $product_val = $product->get_attribute($attr_key);
    return $product_val == $attr_value;
}

function published_field($product, $parent_product, $allParams) {
    if ($allParams['selection'] || $allParams['unselection'] ) {
        $is_selected = is_selected($product, $parent_product, $allParams);
        return $is_selected ? 'pubblicato' : "";
    } else {
        // se la selezione non è attiva, mostra se i prodotti "sarebbero" selezionati con i parametri di selezione normali
        $attr = 'trovaprezzi';
        $value = 'pubblicato';
        $would_be_selected = match_attribute_with_parent($product, $parent_product, $attr, $value);
        return $would_be_selected ? 'pubblicato' : "";
    }
}


function url_origin($s)
{
    $ssl = (!empty($s['HTTPS']) && $s['HTTPS'] == 'on');
    $sp = strtolower($s['SERVER_PROTOCOL']);
    $protocol = substr($sp, 0, strpos($sp, '/')) . (($ssl) ? 's' : '');
    $port = $s['SERVER_PORT'];
    $port = ((!$ssl && $port == '80') || ($ssl && $port == '443')) ? '' : ':' . $port;
    $host = isset($s['HTTP_HOST']) ? $s['HTTP_HOST'] : null;
    $host = isset($host) ? $host : $s['SERVER_NAME'] . $port;
    return $protocol . '://' . $host;
}

function getProductsWC($allParams)
{
    if(array_fetch($allParams, 'productId', false)) {
        return [wc_get_product($allParams['productId'])];
    }
    $query = WCproductQueryFor($allParams);
    return wc_get_products($query);
}
function WCproductQueryFor($allParams)
{
    $maxProd = -1;
    if (array_fetch($allParams, 'only_available', "off") == "on") {
        $stock_clause = [
            'stock_status' => 'instock'
        ];
    } else {
        $stock_clause = [];
    }

    return array_merge(
        [
            "posts_per_page" => $maxProd,
            "post_status" => "publish",
        ],
        $stock_clause
    );
}

class WordpressHack
{
    /**
     * @param $origin string
     */
    function disableWordpressRedirect($origin) {
        define('WP_HOME', $origin);
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }
}

/**
 * @param $stayParam string
 * @param $wordpressHack WordpressHack
 * @param $url_origin string
 */
function maybeDisableWordpressRedirect($stayParam, $wordpressHack, $url_origin)
{
    switch ($stayParam) {
        case "on":
            $wordpressHack->disableWordpressRedirect($url_origin);
            break;
        case "echo":
            var_dump($url_origin);
            break;
        default:
            break;
    }
}

/**
 * @param $products
 * @return array<integer>
 */
function extractIDsFromProductList($products)
{
    $result = [];

    foreach ($products as $product) {
        array_push($result, $product->get_id());
   
        if ($product->get_type() == "variable") {
            foreach ($product->get_children() as $variation_id) {
                array_push($result, $variation_id);
            }
        }
    }
    
    return $result;
}



function printProductOrVariation($allParams, $coreFunctions, $product, $taxonomyNames, $xmlw, $linePrinter, $parent_product, $price_source = null) {
    $PRODUCT = getProductDetailsWooCommerce($product, $taxonomyNames, $allParams, $parent_product, $price_source);

    if (shouldSkipProduct($PRODUCT, $allParams)) return;
    
    $output_color = '#FFFFFF';
    if ($PRODUCT[PROD_TYPE] == 'grouped') {
        if (!isDebugEnabled()) return;
        $output_color = LIGHT_RED;
        $PRODUCT[PROD_TYPE] .= " (nascosto)";
    }
    
    //CustomParam
    if ($allParams['customparam1'] != "none") {
        $PRODUCT[CUSTOM_PARAM1] = getGenericAttribute($allParams['customparam1'], $product);
    }
    if ($allParams['customparam2'] != "none") {
        $PRODUCT[CUSTOM_PARAM2] = getGenericAttribute($allParams['customparam2'], $product);
    }
    if ($allParams['customparam3'] != "none") {
        $PRODUCT[CUSTOM_PARAM3] = getGenericAttribute($allParams['customparam3'], $product);
    }
    if ($allParams['customparam4'] != "none") {
        $PRODUCT[CUSTOM_PARAM4] = getGenericAttribute($allParams['customparam4'], $product);
    }
    if ($allParams['customparam5'] != "none") {
        $PRODUCT[CUSTOM_PARAM5] = getGenericAttribute($allParams['customparam5'], $product);
    }

    if ($allParams['custom_id']) {
        $PRODUCT[CUSTOM_ID] = custom_id($PRODUCT, $allParams);
    }

    $gallery = getOtherImages($product);
    $PRODUCT[IMAGE1] = (is_array($gallery) && !empty($gallery[0])) ? $gallery[0] : "";
    $PRODUCT[IMAGE2] = (is_array($gallery) && !empty($gallery[1])) ? $gallery[1] : "";
    $PRODUCT[IMAGE3] = (is_array($gallery) && !empty($gallery[2])) ? $gallery[2] : "";
    $PRODUCT[IMAGE4] = (is_array($gallery) && !empty($gallery[3])) ? $gallery[3] : "";
    $PRODUCT[IMAGE5] = (is_array($gallery) && !empty($gallery[4])) ? $gallery[4] : "";

    $stringToPrint = $coreFunctions->PrintListingRow($PRODUCT,
                                                     $PRODUCT['pa_attributes'],
                                                     $allParams['dfseparator'],
                                                     $allParams['params'],
                                                     $allParams['desc_lenght'],
                                                     $allParams['clean_mode'],
                                                     $allParams['force_https'],
                                                     $xmlw,
                                                     $output_color);

    $linePrinter->print_line($stringToPrint);
}

function getFullAttributeNames($products) {
    $taxonomyNames = wc_get_attribute_taxonomy_names();

    foreach ($products as $product) {
        if ($product->get_type() == "variable") {
            $variation_attributes = $product->get_variation_attributes();
            $taxonomyNames = array_unique(array_merge($taxonomyNames, array_keys($variation_attributes)));
        }
        
        $normal_attributes = $product->get_attributes();
        $taxonomyNames = array_unique(array_merge($taxonomyNames, array_keys($normal_attributes)));

    }

    return $taxonomyNames;
}

function determine_wp_load_path() {
    if (file_exists('wp-load.php')) {
        return 'wp-load.php';
    }

    $max_depth = 10;
    $depth = 0;
    $current_dir = __DIR__;
    while ($current_dir !== DIRECTORY_SEPARATOR && $depth < $max_depth) {
        $wp_load_path = $current_dir . DIRECTORY_SEPARATOR . 'wp-load.php';

        if (file_exists($wp_load_path)) {
            return $wp_load_path;
        }

        $current_dir = dirname($current_dir);
        $depth++;
    }

    // If we reach this point, we couldn't find 'wp-load.php' anywhere.
    // We try to load 'wp-load.php' anyway in case of there's a symlink issue or something unexpected, but requiring it will probably be an error.
    return 'wp-load.php';
}
