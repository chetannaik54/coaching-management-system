<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ProfileService;
use App\Components\ProfileFormComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * The profile service instance
     */
    protected ProfileService $profileService;

    /**
     * Create a new controller instance
     */
    public function __construct(ProfileService $profileService)
    {
        $this->profileService = $profileService;
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        
        // Check if user wants to use the enhanced profile form
        $useEnhancedForm = $request->get('enhanced', true);
        
        if ($useEnhancedForm) {
            return view('profile.enhanced-edit', [
                'user' => $user,
                'profileComponent' => new ProfileFormComponent($user)
            ]);
        }
        
        // Fallback to original form
        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        
        try {
            // Check if this is an AJAX request (from the enhanced form)
            if ($request->ajax()) {
                return $this->updateProfileAjax($request);
            }
            
            // Handle traditional form submission
            return $this->updateProfileTraditional($request);
            
        } catch (ValidationException $e) {
            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            
            throw $e;
        } catch (\Exception $e) {
            Log::error('Profile update failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            if ($request->ajax()) {
                return response()->json([
                    'message' => 'An error occurred while updating your profile. Please try again.'
                ], 500);
            }
            
            return Redirect::route('profile.edit')
                ->withErrors(['general' => 'An error occurred while updating your profile. Please try again.']);
        }
    }

    /**
     * Handle AJAX profile update (enhanced form)
     */
    protected function updateProfileAjax(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Get all request data except Laravel-specific fields
        $profileData = $request->except(['_token', '_method']);
        
        // Handle file uploads
        if ($request->hasFile('profile_picture')) {
            $profileData['profile_picture'] = $this->handleProfilePictureUpload($request->file('profile_picture'));
        }
        
        // Update profile using the service
        $success = $this->profileService->updateProfile($user, $profileData);
        
        if ($success) {
            return response()->json([
                'message' => 'Profile updated successfully!',
                'status' => 'success'
            ]);
        }
        
        return response()->json([
            'message' => 'Failed to update profile. Please try again.'
        ], 500);
    }

    /**
     * Handle traditional form submission (original form)
     */
    protected function updateProfileTraditional(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        
        // Check if using enhanced profile service
        if ($request->has('use_enhanced_service')) {
            $success = $this->profileService->updateProfile($user, $request->validated());
            
            if ($success) {
                return Redirect::route('profile.edit')->with('status', 'profile-updated');
            }
            
            return Redirect::route('profile.edit')
                ->withErrors(['general' => 'Failed to update profile. Please try again.']);
        }
        
        // Original Laravel Fortify logic
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Handle profile picture upload
     */
    protected function handleProfilePictureUpload($file): ?string
    {
        try {
            if (!$file->isValid()) {
                throw new \Exception('Invalid file upload');
            }
            
            // Validate file type and size
            $allowedTypes = ['jpeg', 'jpg', 'png', 'gif'];
            $extension = $file->getClientOriginalExtension();
            
            if (!in_array(strtolower($extension), $allowedTypes)) {
                throw new \Exception('Invalid file type. Only JPEG, PNG, and GIF files are allowed.');
            }
            
            if ($file->getSize() > 2048 * 1024) { // 2MB limit
                throw new \Exception('File size too large. Maximum size is 2MB.');
            }
            
            // Store the file
            $path = $file->store('profile-pictures', 'public');
            
            return $path;
            
        } catch (\Exception $e) {
            Log::error('Profile picture upload failed', [
                'error' => $e->getMessage()
            ]);
            
            throw new ValidationException(validator([], []), [
                'profile_picture' => [$e->getMessage()]
            ]);
        }
    }

    /**
     * Get profile fields for a specific user (API endpoint)
     */
    public function getFields(Request $request): JsonResponse
    {
        $user = $request->user();
        
        try {
            $fields = $this->profileService->getProfileFields($user);
            $validationRules = $this->profileService->getValidationRules($user);
            
            return response()->json([
                'fields' => $fields,
                'validation_rules' => $validationRules
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to get profile fields', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'message' => 'Failed to load profile fields'
            ], 500);
        }
    }

    /**
     * Get emergency contacts for the user
     */
    public function getEmergencyContacts(Request $request): JsonResponse
    {
        $user = $request->user();
        
        try {
            $contacts = $this->profileService->getEmergencyContacts($user);
            
            return response()->json([
                'contacts' => $contacts
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to get emergency contacts', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'message' => 'Failed to load emergency contacts'
            ], 500);
        }
    }

    /**
     * Update emergency contacts
     */
    public function updateEmergencyContacts(Request $request): JsonResponse
    {
        $user = $request->user();
        
        try {
            $contactData = $request->only([
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_relationship',
                'parent_name',
                'parent_phone',
                'parent_email'
            ]);
            
            $success = $this->profileService->updateEmergencyContacts($user, $contactData);
            
            if ($success) {
                return response()->json([
                    'message' => 'Emergency contacts updated successfully!'
                ]);
            }
            
            return response()->json([
                'message' => 'Failed to update emergency contacts'
            ], 500);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('Failed to update emergency contacts', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'message' => 'Failed to update emergency contacts'
            ], 500);
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
