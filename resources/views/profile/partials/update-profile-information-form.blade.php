<section>
    <h2 class="card-title">{{ __('Profile Information') }}</h2>
    <p class="card-subtitle">
        {{ __("Update your account's profile information.") }}
    </p>

    <form method="post" action="{{ route('profile.update') }}" class="profile-form">
        @csrf
        @method('patch')

        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" placeholder="Your display name" required autofocus autocomplete="name">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="username">{{ __('Username') }}</label>
            <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" placeholder="your_username" required autocomplete="username">
            @error('username')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="bio">{{ __('Bio') }}</label>
            <textarea id="bio" name="bio" rows="3" placeholder="Tell us about yourself">{{ old('bio', $user->bio) }}</textarea>
            @error('bio')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="location">{{ __('Location') }}</label>
            <input id="location" name="location" type="text" value="{{ old('location', $user->location) }}" placeholder="e.g. Jakarta, Indonesia" autocomplete="address-level2">
            @error('location')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="profile_pic">{{ __('Profile Picture URL') }}</label>
            <input id="profile_pic" name="profile_pic" type="url" value="{{ old('profile_pic', $user->profile_pic) }}" placeholder="https://example.com/image.jpg">
            @error('profile_pic')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="header_pic">{{ __('Header / Cover URL') }}</label>
            <input id="header_pic" name="header_pic" type="url" value="{{ old('header_pic', $user->header_pic) }}" placeholder="https://example.com/cover.jpg">
            @error('header_pic')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="profile_pos">{{ __('Profile Picture Position') }}</label>
            <input id="profile_pos" name="profile_pos" type="text" value="{{ old('profile_pos', $user->profile_pos ?: '50% 50%') }}" placeholder="50% 50%">
            @error('profile_pos')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="header_pos">{{ __('Header Position') }}</label>
            <input id="header_pos" name="header_pos" type="text" value="{{ old('header_pos', $user->header_pos ?: '50% 50%') }}" placeholder="50% 50%">
            @error('header_pos')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="is_anonymous" class="checkbox-row">
                <input id="is_anonymous" name="is_anonymous" type="checkbox" value="1" @checked(old('is_anonymous', $user->is_anonymous))>
                <span>{{ __('Anonymous mode') }}</span>
            </label>
            @error('is_anonymous')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-actions">
            @if (session('status') === 'profile-updated')
                <p class="form-status">{{ __('Saved.') }}</p>
            @endif

            <a href="{{ route('profile.show', $user->username) }}" class="btn-cancel">{{ __('Cancel') }}</a>
            <button type="submit" class="btn submit">{{ __('Save Profile') }}</button>
        </div>
    </form>
</section>
