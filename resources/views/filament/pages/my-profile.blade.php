<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Profile Information Form (Left, 2 cols) --}}
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 sm:p-8 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Profile Information</h3>

                <form wire:submit="updateProfile" class="space-y-6">
                    {{-- Profile Image --}}
                    <div class="flex items-center gap-4">
                        @if ($avatar)
                            <img src="{{ $avatar->temporaryUrl() }}" alt="Preview" class="h-14 w-14 rounded-full object-cover border border-gray-200">
                        @elseif (auth()->user()?->getFilamentAvatarUrl())
                            <img src="{{ auth()->user()->getFilamentAvatarUrl() }}" alt="{{ auth()->user()->name }}" class="h-14 w-14 rounded-full object-cover border border-gray-200">
                        @else
                            <div class="h-14 w-14 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold text-lg">
                                {{ $this->getUserInitials() }}
                            </div>
                        @endif
                        <div class="flex-1">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Profile Image</label>
                                @if (auth()->user()?->getFilamentAvatarUrl())
                                    <button type="button" wire:click="removeAvatar" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                                        Remove
                                    </button>
                                @endif
                            </div>
                            <input type="file" wire:model="avatar" accept="image/*" class="block w-full text-xs text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800" />
                            <div wire:loading wire:target="avatar" class="text-xs text-gray-500 mt-1">Uploading...</div>
                            @error('avatar') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Name & Email --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Name<span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                wire:model="name" 
                                required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm shadow-sm transition"
                            />
                            @error('name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Email<span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="email" 
                                wire:model="email" 
                                required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm shadow-sm transition"
                            />
                            @error('email') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Password Header --}}
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Change Password (Leave blank to keep current)</span>
                    </div>

                    {{-- Current Password --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Current Password
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input 
                                :type="show ? 'text' : 'password'" 
                                wire:model="current_password" 
                                placeholder="••••••••••"
                                class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm shadow-sm transition"
                            />
                            <button 
                                type="button" 
                                @click="show = !show" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                            >
                                <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                        @error('current_password') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- New Password & Confirm --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                New Password
                            </label>
                            <div class="relative" x-data="{ show: false }">
                                <input 
                                    :type="show ? 'text' : 'password'" 
                                    wire:model="new_password" 
                                    class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm shadow-sm transition"
                                />
                                <button 
                                    type="button" 
                                    @click="show = !show" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                >
                                    <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                </button>
                            </div>
                            @error('new_password') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Confirm New Password
                            </label>
                            <div class="relative" x-data="{ show: false }">
                                <input 
                                    :type="show ? 'text' : 'password'" 
                                    wire:model="new_password_confirmation" 
                                    class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm shadow-sm transition"
                                />
                                <button 
                                    type="button" 
                                    @click="show = !show" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                >
                                    <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Submit Button --}}
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            class="inline-flex items-center justify-center px-6 py-2.5 rounded-xl font-medium text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                        >
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Account Details Card (Right, 1 col) --}}
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Account Details</h3>

                <div class="flex flex-col items-center pb-6 border-b border-gray-100 dark:border-gray-800">
                    <div class="w-20 h-20 rounded-full bg-slate-900 text-white flex items-center justify-center text-2xl font-bold shadow-sm mb-2">
                        {{ $this->getUserInitials() }}
                    </div>
                </div>

                <div class="mt-6 space-y-4 text-sm">
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Name</span>
                        <span class="text-gray-900 dark:text-white font-semibold">{{ auth()->user()?->name }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Email</span>
                        <span class="text-gray-900 dark:text-white font-semibold truncate max-w-[180px]">{{ auth()->user()?->email }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Role</span>
                        <span class="text-gray-900 dark:text-white font-semibold">{{ ucfirst(auth()->user()?->role ?? 'Admin') }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-500 dark:text-gray-400 font-medium">Joined</span>
                        <span class="text-gray-900 dark:text-white font-semibold">{{ auth()->user()?->created_at?->format('M d, Y') ?? '—' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
