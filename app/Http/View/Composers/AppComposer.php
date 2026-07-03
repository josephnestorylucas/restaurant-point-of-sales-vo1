<?php

namespace App\Http\View\Composers;

use App\Models\Setting;
use Illuminate\View\View;

class AppComposer
{
    /**
     * Memoized settings row so the composer hits the DB once per request
     * instead of on every master() call (compose/tax/printer configs).
     *
     * @var \App\Models\Setting|null
     */
    protected $settings = null;

    /**
     * Application configuration for injecting to views
     *
     * @param View $view view
     */
    public function compose(View $view)
    {
        $setting = $this->master();
        $view->with('fav_icon', $setting->app_icon)
            ->with(
                'app_data',
                [
                    'url' => url('/'),
                    'name' => $setting->app_name,
                    'phone' => $setting->app_phone,
                    'address' => $setting->app_address,
                    'portal_about' => $setting->app_about,
                    'register' => $setting->app_user_registration,
                    'icon' => $setting->app_icon,
                    'background' => $setting->app_background,
                    'recaptcha_enabled' => $setting->recaptcha_enabled,
                    'recaptcha_public' => $setting->recaptcha_public,
                    'meta_home_title' => $setting->meta_home_title,
                    'app_date_format' => $setting->app_date_format,
                    'app_date_locale' => $setting->app_date_locale,
                    'app_timezone' => $setting->app_timezone,
                    'currency_symbol' => $setting->currency_symbol,
                    'currency_symbol_on_left' => $setting->currency_symbol_on_left,
                    'tax_setup' => $this->getTaxConfig(),
                    'synchronizer_dispay' => config('laravel-translatable-string-exporter.synchronizer_state', false),
                    'is_demo_mode' => config('app.demo_mode'),
                    'version' => config('app.version'),
                    'printer' => $this->getPrinterConfig(),
                    'application_pack' => $this->getApplicationPack(),
                    'time_date_formats' => config('date-time.formats'),
                    'order_types' => $this->getOrderTypes(),
                    'app_direction' => config('app.direction', 'ltl'),
                    'tax_id' => $setting->vat_number ?? null,
                    'modes' => config('app.modes'),
                ]
            );
    }

    protected function getPrinterConfig()
    {
        $config = $this->master();
        return [
            'print_font_family' => $config->print_font_family,
            'print_name_address_position' => $config->print_name_address_position,
            'print_name_address_size' => $config->print_name_address_size,
            'print_header_footer_size' => $config->print_header_footer_size,
            'print_items_font_size' => $config->print_items_font_size,
            'print_terms_conditions_font_size' => $config->print_terms_conditions_font_size,
            'print_font_color' => $config->print_font_color,
            'printer_width' => $config->printer_width,
            'printer_height' => $config->printer_height,
            'signature_required' => $config->signature_required,
            'terms_conditions' => $config->terms_conditions,
            'print_auto' => $config->print_auto,
            'invoice_type' => $config->invoice_type_title,
            'display_logo' => $config->display_logo,
        ];
    }

    protected function getOrderTypes()
    {
        $data = [
            ['title' => __('Dining'), 'key' => 'dining'],
            ['title' => __('Pickup'), 'key' => 'pickup'],
            ['title' => __('Delivery'), 'key' => 'dilivery'],
        ];

        if (config('app.modes.disable_room_reservations')) {
            array_push($data, ['title' => __('Room Service'), 'key' => 'roomservice']);
        }

        return $data;
    }

    protected function getApplicationPack()
    {
        return config('app.pack', null);
    }

    protected function master()
    {
        return $this->settings ??= Setting::find(1);
    }

    protected function getTaxConfig()
    {
        $configs = $this->master();
        return [
            'tax_title' => $configs->tax_title,
            'rate' => $configs->tax_rate,
            'tax_rate' => $configs->tax_rate,
            'is_tax_fix' => $configs->is_tax_fix,
            'is_tax_included' => $configs->is_tax_included,
            'tax_id' => $configs->tax_id,
            'is_vat' => $configs->is_vat,
        ];
    }
}
