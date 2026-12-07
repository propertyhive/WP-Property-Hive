<?php
defined('ABSPATH') || exit;

/** Shared behaviour without registering an extra base element in Breakdance. */
trait PH_Breakdance_Element {
    public static function slug() { return static::class; }
    public static function name() { return PH_Breakdance_Render::definitions()[static::KEY][0]; }
    public static function category() { return 'property-hive'; }
    public static function uiIcon() { return 'HouseIcon'; }
    public static function className() { return 'phbd-' . static::KEY; }
    public static function template() { return '%%SSR%%'; }
    public static function dependencies() {
        $base = PH()->plugin_url();
        $dependency = array('scripts' => array($base . '/assets/js/breakdance/breakdance.js?ver=' . PH_VERSION), 'styles' => array($base . '/assets/css/breakdance.css?ver=' . PH_VERSION));
        if (in_array(static::KEY, array('property-map', 'property-map-link'), true)) {
            $provider = get_option('propertyhive_maps_provider');
            $assets = PH()->plugin_url() . '/assets/js/';
            if ($provider === 'mapbox') {
                $dependency['scripts'][] = $assets . 'mapbox/mapbox-gl.js';
                $dependency['styles'][] = $assets . 'mapbox/mapbox-gl.css';
            } elseif ($provider === 'osm') {
                $dependency['scripts'][] = $assets . 'leaflet/leaflet.js';
                $dependency['styles'][] = $assets . 'leaflet/leaflet.css';
            } else {
                $dependency['scripts'][] = add_query_arg('key', get_option('propertyhive_google_maps_api_key', ''), 'https://maps.googleapis.com/maps/api/js');
            }
        }
        return array($dependency);
    }
    public static function description() { return 'Property Hive ' . static::name() . '. Uses the current property in single templates and post loops. Select a property in the template preview picker.'; }
    public static function ssr($propertiesData, $parentPropertiesData = array(), $isBuilder = false, $repeaterItemNodeId = null) {
        return PH_Breakdance_Render::render(static::KEY, $propertiesData['content']['property'] ?? array(), $isBuilder);
    }
    public static function contentControls() {
        $controls = array();
        foreach (PH_Breakdance_Render::controls(static::KEY) as $key => $spec) {
            $options = array('type' => $spec[1], 'layout' => 'vertical');
            if (isset($spec[3])) {
                $options['items'] = array();
                foreach ($spec[3] as $value => $label) {
                    $options['items'][] = array('value' => (string) $value, 'text' => $label);
                }
            }
            $controls[] = \Breakdance\Elements\control($key, $spec[0], $options);
        }
        return array(\Breakdance\Elements\controlSection('property', 'Property Hive', $controls));
    }
    public static function defaultProperties() {
        $defaults = array();
        foreach (PH_Breakdance_Render::controls(static::KEY) as $key => $spec) {
            $defaults[$key] = $spec[2];
        }
        return array('content' => array('property' => $defaults));
    }
    public static function propertyPathsToSsrElementWhenValueChanges() {
        return array_map(static function ($key) { return 'content.property.' . $key; }, array_keys(PH_Breakdance_Render::controls(static::KEY)));
    }
    public static function designControls() {
        return array(
            \Breakdance\Elements\PresetSections\getPresetSection('EssentialElements\\typography_with_effects_and_align', 'Typography', 'typography', array('type' => 'popout')),
            \Breakdance\Elements\PresetSections\getPresetSection('EssentialElements\\spacing_padding_all', 'Padding', 'padding', array('type' => 'popout')),
            \Breakdance\Elements\PresetSections\getPresetSection('EssentialElements\\spacing_margin_y', 'Spacing', 'spacing', array('type' => 'popout')),
            \Breakdance\Elements\PresetSections\getPresetSection('EssentialElements\\borders', 'Borders', 'borders', array('type' => 'popout')),
        );
    }
    public static function cssTemplate() {
        return '%%SELECTOR%% { {{ macros.typography(design.typography, globalSettings) }} {{ macros.spacing_padding_all(design.padding) }} {{ macros.spacing_margin_y(design.spacing) }} {{ macros.borders(design.borders) }} }';
    }
}
