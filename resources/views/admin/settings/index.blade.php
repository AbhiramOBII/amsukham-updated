@extends('admin.layouts.app')

@section('title', 'Site Settings')
@section('page-title', 'Site Settings')

@section('content')
<div class="max-w-4xl">
    @if($settings->isEmpty())
        <div class="bg-white rounded-lg shadow p-6 text-center">
            <p class="text-gray-500 mb-4">No settings found. Click below to create default settings.</p>
            <a href="{{ route('admin.settings.seed') }}" class="inline-block bg-amber-600 text-white px-6 py-2 rounded hover:bg-amber-700">
                Create Default Settings
            </a>
        </div>
    @else
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            @foreach($settings as $group => $groupSettings)
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 capitalize border-b pb-2">{{ $group }} Settings</h3>
                    <div class="space-y-4">
                        @foreach($groupSettings as $setting)
                            <div>
                                <label for="{{ $setting->key }}" class="block text-sm font-medium text-gray-700 mb-1">
                                    {{ $setting->label }}
                                </label>
                                @if($setting->type === 'textarea')
                                    <textarea 
                                        name="{{ $setting->key }}" 
                                        id="{{ $setting->key }}" 
                                        rows="3"
                                        class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                    >{{ $setting->value }}</textarea>
                                @elseif($setting->type === 'richtext')
                                    <textarea
                                        name="{{ $setting->key }}"
                                        id="{{ $setting->key }}"
                                        class="richtext-editor w-full border border-gray-300 rounded px-3 py-2"
                                    >{{ $setting->value }}</textarea>
                                    @isset(\App\Models\SiteSetting::POLICIES[$setting->key])
                                        <template id="{{ $setting->key }}_default">@include(\App\Models\SiteSetting::POLICIES[$setting->key][1])</template>
                                        <div class="flex items-center justify-between gap-4 mt-2">
                                            <p class="text-xs text-gray-500">Leave empty to keep showing the built-in text on the website.</p>
                                            <button type="button" onclick="loadPolicyDefault('{{ $setting->key }}')" class="text-sm text-amber-600 hover:text-amber-700 whitespace-nowrap">
                                                Start from current page text
                                            </button>
                                        </div>
                                    @endisset
                                @elseif($setting->type === 'password')
                                    <div class="relative">
                                        <input 
                                            type="password" 
                                            name="{{ $setting->key }}" 
                                            id="{{ $setting->key }}" 
                                            value="{{ $setting->value }}"
                                            class="w-full border border-gray-300 rounded px-3 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                        >
                                        <button type="button" onclick="togglePassword('{{ $setting->key }}')" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>
                                    </div>
                                @elseif($setting->type === 'select' && $setting->key === 'razorpay_mode')
                                    <select 
                                        name="{{ $setting->key }}" 
                                        id="{{ $setting->key }}"
                                        class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                    >
                                        <option value="test" {{ $setting->value === 'test' ? 'selected' : '' }}>Test Mode</option>
                                        <option value="live" {{ $setting->value === 'live' ? 'selected' : '' }}>Live Mode</option>
                                    </select>
                                @elseif($setting->type === 'toggle')
                                    <div class="flex items-center gap-3">
                                        <input type="hidden" name="{{ $setting->key }}" value="0">
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" name="{{ $setting->key }}" value="1" {{ $setting->value ? 'checked' : '' }} class="sr-only peer">
                                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-amber-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600"></div>
                                        </label>
                                        <span class="text-sm text-gray-600">{{ $setting->value ? 'Enabled' : 'Disabled' }}</span>
                                    </div>
                                @elseif($setting->type === 'number')
                                    <input 
                                        type="number" 
                                        name="{{ $setting->key }}" 
                                        id="{{ $setting->key }}" 
                                        value="{{ $setting->value }}"
                                        min="0"
                                        step="1"
                                        class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                    >
                                @else
                                    <input 
                                        type="text" 
                                        name="{{ $setting->key }}" 
                                        id="{{ $setting->key }}" 
                                        value="{{ $setting->value }}"
                                        class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                    >
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end gap-4">
                <a href="{{ route('admin.settings.seed') }}" class="px-6 py-2 border border-gray-300 rounded hover:bg-gray-50">
                    Reset to Defaults
                </a>
                <button type="submit" class="bg-amber-600 text-white px-6 py-2 rounded hover:bg-amber-700">
                    Save Settings
                </button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
    const richTextEditors = {};

    document.querySelectorAll('textarea.richtext-editor').forEach((el) => {
        ClassicEditor.create(el, {
            toolbar: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', '|', 'undo', 'redo'],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Heading', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Subheading', class: 'ck-heading_heading3' },
                ],
            },
        }).then((editor) => {
            richTextEditors[el.id] = editor;
        }).catch(console.error);
    });

    function loadPolicyDefault(key) {
        const editor = richTextEditors[key];
        const template = document.getElementById(key + '_default');
        if (!editor || !template) return;
        if (editor.getData().trim() !== '' && !confirm('Replace what is in the editor with the current page text?')) return;
        editor.setData(template.innerHTML);
    }

    function togglePassword(id) {
        const input = document.getElementById(id);
        input.type = input.type === 'password' ? 'text' : 'password';
    }
</script>
@endpush
@endsection
