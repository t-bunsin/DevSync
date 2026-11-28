{{-- Shared by create and edit. $user is an empty model on create.

     Layout: numbered section cards on the left, a sticky side panel on the
     right (live preview of the account + the pre-save checklist). The preview
     and password checklist are driven by users-create.js; without JS the form
     still submits normally and the rules simply read as a static list. --}}
@php
    $isEdit = $user->exists;

    // Guarded on $isEdit so an unsaved model never touches its relations.
    $currentRole = old('role', $isEdit ? ($user->primaryRole()?->code ?? 'employee') : 'employee');
    $currentCompany = old('company_name', $isEdit ? $user->employerProfile?->company_name : null);
    $currentStatus = old('status', $user->status ?? 'active');
    $isKhmer = app()->getLocale() === 'kh';

    $roleName = fn ($role) => $isKhmer && $role->name_km ? $role->name_km : $role->name_en;
    $currentRoleModel = $roles->firstWhere('code', $currentRole);

    $previewName = trim(old('first_name', $user->first_name) . ' ' . old('last_name', $user->last_name));
    $previewEmail = old('email', $user->email);
    $previewInitials = collect(preg_split('/\s+/', $previewName, -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $previewAvatar = $isEdit ? $user->avatarUrl() : null;

    $roleIcons = [
        'admin' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="M9 12l2 2 4-4" />',
        'employer' => '<rect x="2" y="7" width="20" height="14" rx="2" /><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2" /><path d="M2 13h20" />',
        'employee' => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" /><circle cx="12" cy="7" r="4" />',
    ];
    $statusLabel = fn ($status) => trim(\Illuminate\Support\Str::before(__('ui.bo.users.form.status_' . $status), '—'));
@endphp

@if ($errors->any())
    <div class="kh-bo__errors" role="alert" tabindex="-1">
        <strong>{{ __('ui.bo.check_fields') }}</strong>
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="kh-uf">
    <div class="kh-uf__main">
        {{-- 1 · Personal information --}}
        <section class="kh-uf__section" aria-labelledby="kh-uf-personal">
            <header class="kh-uf__section-head">
                <span class="kh-uf__step" aria-hidden="true">1</span>
                <div>
                    <h2 id="kh-uf-personal">{{ __('ui.bo.users.form.personal') }}</h2>
                    <p>{{ $isEdit ? __('ui.bo.users.form.personal_hint_edit') : __('ui.bo.users.form.personal_hint_create') }}</p>
                </div>
            </header>

            <div class="kh-bo__grid">
                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="first_name">{{ __('ui.bo.users.form.first_name') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <input @class(['kh-bo__control', 'is-invalid' => $errors->has('first_name')])
                        id="first_name" name="first_name" type="text" maxlength="80" required autofocus
                        autocomplete="given-name" data-preview-source="first"
                        value="{{ old('first_name', $user->first_name) }}" placeholder="{{ __('ui.bo.users.form.first_name_placeholder') }}">
                    @error('first_name') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="last_name">{{ __('ui.bo.users.form.last_name') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <input @class(['kh-bo__control', 'is-invalid' => $errors->has('last_name')])
                        id="last_name" name="last_name" type="text" maxlength="80" required
                        autocomplete="family-name" data-preview-source="last"
                        value="{{ old('last_name', $user->last_name) }}" placeholder="{{ __('ui.bo.users.form.last_name_placeholder') }}">
                    @error('last_name') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <p class="kh-bo__hint kh-bo__field--wide kh-uf__under">{{ __('ui.bo.users.form.name_hint') }}</p>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="email">{{ __('ui.bo.users.form.email') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <div class="kh-bo__input">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" /></svg>
                        <input @class(['kh-bo__control', 'is-invalid' => $errors->has('email')])
                            id="email" name="email" type="email" required
                            autocomplete="email" inputmode="email" spellcheck="false" data-preview-source="email"
                            value="{{ old('email', $user->email) }}" placeholder="{{ __('ui.bo.users.form.email_placeholder') }}">
                    </div>
                    @error('email') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="phone">{{ __('ui.bo.users.form.phone') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <div class="kh-bo__input">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1.9.4 1.8.7 2.7a2 2 0 01-.5 2.1L8 9.8a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.7.7a2 2 0 011.7 2z" /></svg>
                        <input @class(['kh-bo__control', 'is-invalid' => $errors->has('phone')])
                            id="phone" name="phone" type="tel" maxlength="30" required
                            autocomplete="tel" inputmode="tel"
                            value="{{ old('phone', $user->phone) }}" placeholder="+855 12 345 678">
                    </div>
                    <span class="kh-bo__hint">{{ __('ui.bo.users.form.phone_hint') }}</span>
                    @error('phone') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="status">{{ __('ui.bo.users.form.status') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <select @class(['kh-bo__control', 'is-invalid' => $errors->has('status')]) id="status" name="status" required data-preview-source="status">
                        @foreach (['active', 'pending', 'suspended', 'banned'] as $status)
                            <option value="{{ $status }}" data-short="{{ $statusLabel($status) }}" @selected($currentStatus === $status)>
                                {{ __('ui.bo.users.form.status_' . $status) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="preferred_locale">{{ __('ui.bo.users.form.locale') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    @php($currentLocale = old('preferred_locale', $user->preferred_locale ?? 'en'))
                    <select @class(['kh-bo__control', 'is-invalid' => $errors->has('preferred_locale')])
                        id="preferred_locale" name="preferred_locale" required>
                        <option value="en" @selected($currentLocale === 'en')>{{ __('ui.language.english') }}</option>
                        <option value="km" @selected($currentLocale === 'km')>{{ __('ui.language.khmer') }}</option>
                    </select>
                    @error('preferred_locale') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>

        {{-- 2 · Access and security --}}
        <section class="kh-uf__section" aria-labelledby="kh-uf-access">
            <header class="kh-uf__section-head">
                <span class="kh-uf__step" aria-hidden="true">2</span>
                <div>
                    <h2 id="kh-uf-access">{{ __('ui.bo.users.form.access') }}</h2>
                    <p>{{ $isEdit ? __('ui.bo.users.form.access_hint_edit') : __('ui.bo.users.form.access_hint_create') }}</p>
                </div>
            </header>

            <div class="kh-bo__grid">
                {{-- Role: one card per assignable role instead of a long select,
                     so the description is readable rather than crammed into an
                     option label. Still a plain radio group named "role". --}}
                <fieldset class="kh-bo__field kh-bo__field--wide kh-uf__roles" data-role-select>
                    <legend class="kh-bo__label">{{ __('ui.bo.users.form.role') }} <span class="kh-bo__required" aria-hidden="true">*</span></legend>
                    <div class="kh-uf__role-grid">
                        @foreach ($roles as $role)
                            <label @class(['kh-uf__role', 'kh-uf__role--' . $role->code, 'is-invalid' => $errors->has('role')])>
                                <input type="radio" name="role" value="{{ $role->code }}" required @checked($currentRole === $role->code)>
                                <span class="kh-uf__role-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $roleIcons[$role->code] ?? $roleIcons['employee'] !!}</svg>
                                </span>
                                <span class="kh-uf__role-body">
                                    <strong data-role-name>{{ $roleName($role) }}</strong>
                                    <span>{{ $role->description }}</span>
                                </span>
                                <span class="kh-uf__role-check" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5" /></svg>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <span class="kh-bo__hint">{{ $isEdit ? __('ui.bo.users.form.role_hint_edit') : __('ui.bo.users.form.role_hint_create') }}</span>
                    @error('role') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </fieldset>

                {{-- Company name only applies to employers; users-create.js hides it
                     and drops the required flag for every other role. --}}
                <div class="kh-bo__field kh-bo__field--wide" data-employer-only
                    @if ($currentRole !== 'employer') hidden @endif>
                    <label class="kh-bo__label" for="company_name">{{ __('ui.bo.users.form.company') }} <span class="kh-bo__required" aria-hidden="true">*</span></label>
                    <div class="kh-bo__input">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18" /><path d="M5 21V7l7-4 7 4v14" /><path d="M9 9h2M9 13h2M9 17h2M13 9h2M13 13h2M13 17h2" /></svg>
                        <input @class(['kh-bo__control', 'is-invalid' => $errors->has('company_name')])
                            id="company_name" name="company_name" type="text" maxlength="255"
                            value="{{ $currentCompany }}" placeholder="{{ __('ui.bo.users.form.company_placeholder') }}">
                    </div>
                    <span class="kh-bo__hint">{{ $isEdit ? __('ui.bo.users.form.company_hint_edit') : __('ui.bo.users.form.company_hint_create') }}</span>
                    @error('company_name') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                {{-- On edit the password is optional: leaving both boxes empty keeps the
                     current one, which is why nothing here is required. --}}
                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="inputPassword">
                        {{ $isEdit ? __('ui.bo.users.form.password_new') : __('ui.bo.users.form.password') }}
                        @unless ($isEdit) <span class="kh-bo__required" aria-hidden="true">*</span> @endunless
                    </label>
                    <div class="kh-bo__password">
                        <input @class(['kh-bo__control', 'is-invalid' => $errors->has('password')])
                            id="inputPassword" name="password" type="password" minlength="8" autocomplete="new-password"
                            aria-describedby="kh-uf-pw-rules"
                            @unless ($isEdit) required @endunless
                            placeholder="{{ $isEdit ? __('ui.bo.users.form.password_placeholder_edit') : __('ui.bo.users.form.password_placeholder') }}">
                        <button class="kh-bo__password-toggle" type="button" data-password-toggle="inputPassword"
                            aria-label="{{ __('ui.bo.users.form.show_password') }}" aria-pressed="false">
                            <i class="far fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password') <span class="kh-bo__error">{{ $message }}</span> @enderror
                </div>

                <div class="kh-bo__field">
                    <label class="kh-bo__label" for="inputPasswordConfirm">
                        {{ $isEdit ? __('ui.bo.users.form.password_confirm_new') : __('ui.bo.users.form.password_confirm') }}
                        @unless ($isEdit) <span class="kh-bo__required" aria-hidden="true">*</span> @endunless
                    </label>
                    <div class="kh-bo__password">
                        <input class="kh-bo__control" id="inputPasswordConfirm" name="password_confirmation"
                            type="password" minlength="8" autocomplete="new-password"
                            @unless ($isEdit) required @endunless
                            placeholder="{{ $isEdit ? __('ui.bo.users.form.password_confirm_placeholder_edit') : __('ui.bo.users.form.password_confirm_placeholder') }}">
                        <button class="kh-bo__password-toggle" type="button" data-password-toggle="inputPasswordConfirm"
                            aria-label="{{ __('ui.bo.users.form.show_password_confirm') }}" aria-pressed="false">
                            <i class="far fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <span class="kh-uf__match" data-pw-match hidden
                        data-ok="{{ __('ui.bo.users.form.pw_match') }}" data-bad="{{ __('ui.bo.users.form.pw_mismatch') }}"></span>
                </div>

                {{-- Mirrors RegisterController::passwordRules(); the server stays
                     the authority, this only shows progress while typing. --}}
                <div class="kh-bo__field--wide kh-uf__pw" id="kh-uf-pw-rules">
                    @if ($isEdit)
                        <p class="kh-bo__hint">{{ __('ui.bo.users.form.password_hint_edit') }}</p>
                    @endif
                    <ul class="kh-uf__rules" data-pw-rules>
                        <li data-rule="length">{{ __('ui.bo.users.form.pw_rule_length') }}</li>
                        <li data-rule="case">{{ __('ui.bo.users.form.pw_rule_case') }}</li>
                        <li data-rule="number">{{ __('ui.bo.users.form.pw_rule_number') }}</li>
                        <li data-rule="symbol">{{ __('ui.bo.users.form.pw_rule_symbol') }}</li>
                    </ul>
                </div>
            </div>

            {{-- The shared card footer, same as every other kh-bo form. --}}
            <div class="kh-bo__form-actions">
                <p class="kh-bo__form-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 018 0v4" /></svg>
                    {{ __('ui.bo.users.form.hashed_note') }}
                </p>
                <a class="kh-bo__btn kh-bo__btn--ghost" href="{{ route('users') }}">{{ __('ui.bo.job_posts.form.cancel') }}</a>
                <button class="kh-bo__btn" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5" /></svg>
                    {{ $isEdit ? __('ui.bo.save') : __('ui.bo.users.form.submit_create') }}
                </button>
            </div>
        </section>
    </div>

    <aside class="kh-uf__side">
        {{-- Live preview: how the account will read in the users list. --}}
        <div class="kh-uf__card kh-uf__preview" aria-hidden="true">
            <span class="kh-uf__card-kicker">{{ __('ui.bo.users.form.preview') }}</span>
            <div class="kh-uf__preview-id">
                <span class="kh-uf__avatar" data-preview-avatar data-fallback="?">
                    @if ($previewAvatar)
                        <img src="{{ $previewAvatar }}" alt="">
                    @else
                        {{ $previewInitials ?: '?' }}
                    @endif
                </span>
                <div>
                    <strong data-preview-name data-fallback="{{ __('ui.bo.users.form.preview_name') }}">{{ $previewName ?: __('ui.bo.users.form.preview_name') }}</strong>
                    <span data-preview-email data-fallback="{{ __('ui.bo.users.form.preview_email') }}">{{ $previewEmail ?: __('ui.bo.users.form.preview_email') }}</span>
                </div>
            </div>
            <div class="kh-uf__preview-tags">
                <span class="kh-uf__tag kh-uf__tag--role" data-preview-role>{{ $currentRoleModel ? $roleName($currentRoleModel) : '—' }}</span>
                <span class="kh-uf__tag kh-uf__tag--status" data-preview-status data-status="{{ $currentStatus }}">{{ $statusLabel($currentStatus) }}</span>
            </div>
        </div>

        <div class="kh-uf__card">
            <span class="kh-uf__card-kicker">{{ __('ui.bo.users.form.before_you_save') }}</span>
            <ol class="kh-uf__checklist">
                <li>
                    <strong>{{ __('ui.bo.users.form.check_email') }}</strong>
                    <span>{{ $isEdit ? __('ui.bo.users.form.check_email_hint_edit') : __('ui.bo.users.form.check_email_hint_create') }}</span>
                </li>
                <li>
                    <strong>{{ $isEdit ? __('ui.bo.users.form.check_perms_edit') : __('ui.bo.users.form.check_perms_create') }}</strong>
                    <span>{{ __('ui.bo.users.form.check_perms_hint') }}</span>
                </li>
                <li>
                    <strong>{{ $isEdit ? __('ui.bo.users.form.check_share_edit') : __('ui.bo.users.form.check_share_create') }}</strong>
                    <span>{{ $isEdit ? __('ui.bo.users.form.check_share_hint_edit') : __('ui.bo.users.form.check_share_hint_create') }}</span>
                </li>
            </ol>
        </div>
    </aside>
</div>
