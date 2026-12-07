<?php
defined('ABSPATH') || exit;

final class PH_Breakdance_Text_Field extends \Breakdance\DynamicData\StringField {
    private $key;
    private $label;
    public function __construct($key, $label) { $this->key = $key; $this->label = $label; }
    public function label() { return $this->label; }
    public function category() { return 'Property Hive'; }
    public function slug() { return 'phbd_' . str_replace('-', '_', $this->key); }
    public function proOnly() { return false; }
    public function availableForPostType($postType) { return $postType === 'property'; }
    public function handler($attributes): \Breakdance\DynamicData\StringData {
        $property = PH_Breakdance_Render::property();
        $value = PH_Breakdance_Render::value($this->key, $property);
        // String fields must not inject markup into text, URL or attribute controls.
        return \Breakdance\DynamicData\StringData::fromString(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES, get_bloginfo('charset')));
    }
}

final class PH_Breakdance_Image_Field extends \Breakdance\DynamicData\ImageField {
    public function label() { return 'Property Main Image'; }
    public function category() { return 'Property Hive'; }
    public function slug() { return 'phbd_main_image'; }
    public function proOnly() { return false; }
    public function availableForPostType($postType) { return $postType === 'property'; }
    public function handler($attributes): \Breakdance\DynamicData\ImageData {
        $property = PH_Breakdance_Render::property();
        $photos = $property ? PH_Breakdance_Render::photos($property, 'full') : array();
        if (!$photos) { return \Breakdance\DynamicData\ImageData::emptyImage(); }
        if ($photos[0]['id']) { return \Breakdance\DynamicData\ImageData::fromAttachmentId((string) $photos[0]['id']); }
        return \Breakdance\DynamicData\ImageData::fromArray(array('url' => esc_url_raw($photos[0]['url']), 'alt' => $photos[0]['alt'], 'type' => 'image'));
    }
}
