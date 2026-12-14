<?php

namespace App\Http\Controllers;

class InstituteHubController extends Controller
{
    public function index()
    {
        $cards = [
            ['icon' => 'fa-school',     'title' => __('School Settings'),    'subtitle' => __('General school settings'),    'route' => 'school-settings.index', 'permission' => 'view_card_school_settings', 'from' => '#4f46e5', 'to' => '#7c3aed'],
            ['icon' => 'fa-certificate','title' => __('Certificate Types'),   'subtitle' => __('Manage certificate types and templates'), 'route' => 'certificates.index', 'permission' => 'view_card_school_settings', 'from' => '#0f766e', 'to' => '#0d9488'],
            ['icon' => 'fa-robot',      'title' => __('AI Model Settings'),  'subtitle' => __('Choose the AI model that reads uploaded documents'), 'route' => 'ai-settings.edit', 'permission' => 'manage_school_settings', 'from' => '#2563eb', 'to' => '#0891b2'],
            ['icon' => 'fa-list',       'title' => __('Student Lists'),      'subtitle' => __('Ethnic groups, shifts, versions and other lists'), 'route' => 'lookups.index', 'permission' => 'view_lookup_lists', 'from' => '#475569', 'to' => '#334155'],
            ['icon' => 'fa-graduation-cap', 'title' => __('Qualifications'), 'subtitle' => __('Manage educational qualifications'), 'route' => 'educational-qualifications.index', 'permission' => 'view_institute_settings', 'from' => '#7c3aed', 'to' => '#db2777'],
            // ['icon' => 'fa-id-card',    'title' => 'ID Card Templates',  'subtitle' => 'Manage ID card templates',   'route' => 'id-card-templates.index', 'permission' => 'view_card_id_card_templates', 'from' => '#0891b2', 'to' => '#0e7490'],
            ['icon' => 'fa-building',   'title' => __('Buildings'),          'subtitle' => __('Manage school buildings'),    'route' => 'buildings.index', 'permission' => 'view_card_buildings', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-door-open',  'title' => __('Rooms'),              'subtitle' => __('Manage rooms'),               'route' => 'rooms.index', 'permission' => 'view_card_rooms', 'from' => '#d97706', 'to' => '#b45309'],
            ['icon' => 'fa-map',        'title' => __('Division'),            'subtitle' => __('Manage divisions'),             'route' => 'division.index', 'permission' => 'view_card_divisions', 'from' => '#4f46e5', 'to' => '#7c3aed'],
            ['icon' => 'fa-map-marked-alt', 'title' => __('District'),         'subtitle' => __('Manage districts'),             'route' => 'district.index', 'permission' => 'view_card_districts', 'from' => '#0891b2', 'to' => '#0e7490'],
            ['icon' => 'fa-shield-alt', 'title' => __('Police Station'),       'subtitle' => __('Manage police stations'),       'route' => 'police-station.index', 'permission' => 'view_card_police_stations', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-mail-bulk',   'title' => __('Post Office'),         'subtitle' => __('Manage post offices'),          'route' => 'post-office.index', 'permission' => 'view_card_post_offices', 'from' => '#d97706', 'to' => '#b45309'],
        ];
        $cards = array_values(array_filter($cards, fn ($card) => auth()->user()?->hasPermission($card['permission'])));

        return view('pages.institute.hub', compact('cards'));
    }
}
