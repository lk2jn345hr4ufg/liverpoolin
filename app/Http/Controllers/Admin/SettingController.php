<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'prompt'        => Setting::get('edit_prompt', ''),
            'geminiModel'   => Setting::get('gemini_model', 'gemini-3.5-flash-lite'),
            'hasKey'        => filled(Setting::get('gemini_api_key')),
            'hasFdKey'      => filled(Setting::get('football_data_key')),
            'fdTeamId'      => Setting::get('football_data_team_id', '64'),
            'translateOnEdit' => Setting::get('translate_on_edit', '1'),
            'contactEmail'    => Setting::get('contact_email', ''),
            'gtmId'           => Setting::get('gtm_id', 'GTM-K25RR92G'),
            'commentSettings' => [
                'comments_enabled'         => (string) Setting::get('comments_enabled', '1'),
                'comments_trust_returning' => (string) Setting::get('comments_trust_returning', '1'),
                'comments_notify'          => (string) Setting::get('comments_notify', '1'),
                'comments_stopwords'       => (string) Setting::get('comments_stopwords', ''),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'edit_prompt'          => 'required|string|max:8000',
            'gemini_model'         => 'required|string|max:100',
            'gemini_api_key'       => 'nullable|string|max:200',
            'football_data_key'    => 'nullable|string|max:200',
            'football_data_team_id'=> 'nullable|integer|min:1|max:999999',
            'translate_on_edit'    => 'nullable|in:0,1',
            'contact_email'        => 'nullable|email|max:190',
            'comments_enabled'         => 'nullable|in:0,1',
            'comments_trust_returning' => 'nullable|in:0,1',
            'comments_notify'          => 'nullable|in:0,1',
            'comments_stopwords'       => 'nullable|string|max:2000',
            'gtm_id'               => ['nullable', 'regex:/^\s*GTM-[A-Za-z0-9]{4,12}\s*$/'],
        ], [
            'gtm_id.regex' => 'ID Google Tag Manager должен выглядеть как GTM-XXXXXXX.',
        ]);

        foreach (['comments_enabled', 'comments_trust_returning', 'comments_notify'] as $k) {
            Setting::set($k, $data[$k] ?? '0');
        }
        Setting::set('comments_stopwords', trim((string) ($data['comments_stopwords'] ?? '')));

        Setting::set('gtm_id', strtoupper(trim((string) ($data['gtm_id'] ?? ''))));

        Setting::set('contact_email', trim((string) ($data['contact_email'] ?? '')));

        Setting::set('edit_prompt', $data['edit_prompt']);
        Setting::set('translate_on_edit', $data['translate_on_edit'] ?? '0');
        Setting::set('gemini_model', trim($data['gemini_model']));

        // Keys are only overwritten when a new value is typed (blank = keep).
        if (filled($data['gemini_api_key'])) {
            Setting::set('gemini_api_key', Crypt::encryptString(trim($data['gemini_api_key'])));
        }

        if (filled($data['football_data_key'])) {
            Setting::set('football_data_key', Crypt::encryptString(trim($data['football_data_key'])));
        }

        if (filled($data['football_data_team_id'])) {
            Setting::set('football_data_team_id', (string) $data['football_data_team_id']);
        }

        return back()->with('ok', 'Настройки сохранены.');
    }
}
