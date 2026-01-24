<?php

namespace App\Components;

use App\Services\ProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class ProfileFormComponent extends BaseComponent
{
    /**
     * The profile service instance
     */
    protected ProfileService $profileService;

    /**
     * The user whose profile is being edited
     */
    public $user;

    /**
     * Profile fields configuration
     */
    public array $fields = [];

    /**
     * Validation rules for the form
     */
    public array $validationRules = [];

    /**
     * Current form data
     */
    public array $formData = [];

    /**
     * Whether to show analytics section
     */
    public bool $showAnalytics;

    /**
     * Whether to show payment section
     */
    public bool $showPayments;

    /**
     * Form sections to display
     */
    public array $sections = [];

    /**
     * Create a new component instance
     */
    public function __construct(
        $user = null,
        bool $showAnalytics = true,
        bool $showPayments = true,
        array $sections = []
    ) {
        parent::__construct();
        
        $this->profileService = app(ProfileService::class);
        $this->user = $user ?? Auth::user();
        $this->showAnalytics = $showAnalytics;
        $this->showPayments = $showPayments;
        $this->sections = $sections;
        
        $this->initializeComponent();
    }

    /**
     * Initialize component data
     */
    protected function initializeComponent(): void
    {
        if (!$this->user) {
            return;
        }

        try {
            // Get profile fields based on user role
            $this->fields = $this->profileService->getProfileFields($this->user);
            
            // Get validation rules
            $this->validationRules = $this->profileService->getValidationRules($this->user);
            
            // Initialize form data with current values
            $this->formData = $this->extractFormData();
            
            // Add integrated sections based on requirements
            $this->addIntegratedSections();
            
        } catch (\Exception $e) {
            \Log::error('ProfileFormComponent initialization failed', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage()
            ]);
            
            $this->fields = [];
            $this->validationRules = [];
            $this->formData = [];
        }
    }

    /**
     * Extract current form data from user and profile
     */
    protected function extractFormData(): array
    {
        $data = [];
        
        foreach ($this->fields as $section => $sectionFields) {
            foreach ($sectionFields as $fieldName => $fieldConfig) {
                $data[$fieldName] = $fieldConfig['value'] ?? '';
            }
        }
        
        return $data;
    }

    /**
     * Add integrated sections for analytics and payments
     */
    protected function addIntegratedSections(): void
    {
        // Add analytics section if enabled and user has access
        if ($this->showAnalytics && $this->shouldShowAnalytics()) {
            $this->fields['analytics'] = $this->getAnalyticsFields();
        }
        
        // Add payment section if enabled and user has access
        if ($this->showPayments && $this->shouldShowPayments()) {
            $this->fields['payment_info'] = $this->getPaymentFields();
        }
    }

    /**
     * Check if analytics section should be shown
     */
    protected function shouldShowAnalytics(): bool
    {
        // Show analytics for all roles except students (unless specifically requested)
        return !$this->isStudent() || in_array('analytics', $this->sections);
    }

    /**
     * Check if payment section should be shown
     */
    protected function shouldShowPayments(): bool
    {
        // Show payments for students and admins/owners
        return $this->isStudent() || $this->isAdmin() || $this->isOwner() || in_array('payment_info', $this->sections);
    }

    /**
     * Get analytics fields configuration
     */
    protected function getAnalyticsFields(): array
    {
        $profile = $this->user->profile;
        
        return [
            'analytics_preferences' => [
                'label' => 'Analytics Preferences',
                'type' => 'json',
                'value' => $profile?->analytics_preferences ?? [],
                'required' => false,
                'readonly' => false,
                'validation' => 'nullable|array',
                'help' => 'Configure your analytics and reporting preferences'
            ],
            'data_sharing_consent' => [
                'label' => 'Data Sharing Consent',
                'type' => 'checkbox',
                'value' => $profile?->data_sharing_consent ?? false,
                'required' => false,
                'readonly' => false,
                'validation' => 'nullable|boolean',
                'help' => 'Allow sharing of anonymized data for system improvement'
            ],
            'performance_tracking' => [
                'label' => 'Performance Tracking',
                'type' => 'select',
                'value' => $profile?->performance_tracking ?? 'basic',
                'required' => false,
                'readonly' => false,
                'options' => [
                    'none' => 'No Tracking',
                    'basic' => 'Basic Tracking',
                    'detailed' => 'Detailed Tracking',
                    'advanced' => 'Advanced Analytics'
                ],
                'validation' => 'nullable|in:none,basic,detailed,advanced'
            ]
        ];
    }

    /**
     * Get payment fields configuration
     */
    protected function getPaymentFields(): array
    {
        $profile = $this->user->profile;
        
        return [
            'payment_method_preference' => [
                'label' => 'Preferred Payment Method',
                'type' => 'select',
                'value' => $profile?->payment_method_preference ?? '',
                'required' => false,
                'readonly' => false,
                'options' => [
                    '' => 'Select Payment Method',
                    'cash' => 'Cash',
                    'bank_transfer' => 'Bank Transfer',
                    'upi' => 'UPI',
                    'card' => 'Credit/Debit Card',
                    'cheque' => 'Cheque'
                ],
                'validation' => 'nullable|in:cash,bank_transfer,upi,card,cheque'
            ],
            'billing_address' => [
                'label' => 'Billing Address',
                'type' => 'textarea',
                'value' => $profile?->billing_address ?? '',
                'required' => false,
                'readonly' => false,
                'validation' => 'nullable|string|max:500',
                'help' => 'Address for billing and payment receipts'
            ],
            'payment_notifications' => [
                'label' => 'Payment Notifications',
                'type' => 'checkbox',
                'value' => $profile?->payment_notifications ?? true,
                'required' => false,
                'readonly' => false,
                'validation' => 'nullable|boolean',
                'help' => 'Receive notifications about payments and dues'
            ]
        ];
    }

    /**
     * Get field sections for organized display
     */
    public function getFieldSections(): array
    {
        $sections = [];
        
        foreach ($this->fields as $sectionKey => $sectionFields) {
            $sections[$sectionKey] = [
                'title' => $this->getSectionTitle($sectionKey),
                'description' => $this->getSectionDescription($sectionKey),
                'fields' => $sectionFields,
                'collapsible' => $this->isSectionCollapsible($sectionKey),
                'expanded' => $this->isSectionExpanded($sectionKey)
            ];
        }
        
        return $sections;
    }

    /**
     * Get section title
     */
    protected function getSectionTitle(string $sectionKey): string
    {
        $titles = [
            'personal_info' => 'Personal Information',
            'contact_info' => 'Contact Information',
            'emergency_contacts' => 'Emergency Contacts',
            'parent_info' => 'Parent/Guardian Information',
            'medical_info' => 'Medical Information',
            'professional_info' => 'Professional Information',
            'additional_info' => 'Additional Information',
            'analytics' => 'Analytics & Reporting',
            'payment_info' => 'Payment Information'
        ];
        
        return $titles[$sectionKey] ?? ucwords(str_replace('_', ' ', $sectionKey));
    }

    /**
     * Get section description
     */
    protected function getSectionDescription(string $sectionKey): string
    {
        $descriptions = [
            'personal_info' => 'Basic personal details and identification information',
            'contact_info' => 'Address and contact details',
            'emergency_contacts' => 'Emergency contact information for urgent situations',
            'parent_info' => 'Parent or guardian contact information',
            'medical_info' => 'Medical conditions and health-related information',
            'professional_info' => 'Professional details and social media links',
            'additional_info' => 'Additional notes and profile customization',
            'analytics' => 'Configure analytics preferences and data sharing settings',
            'payment_info' => 'Payment preferences and billing information'
        ];
        
        return $descriptions[$sectionKey] ?? '';
    }

    /**
     * Check if section is collapsible
     */
    protected function isSectionCollapsible(string $sectionKey): bool
    {
        $collapsibleSections = [
            'medical_info',
            'professional_info',
            'additional_info',
            'analytics',
            'payment_info'
        ];
        
        return in_array($sectionKey, $collapsibleSections);
    }

    /**
     * Check if section is expanded by default
     */
    protected function isSectionExpanded(string $sectionKey): bool
    {
        $expandedSections = [
            'personal_info',
            'contact_info',
            'emergency_contacts',
            'parent_info'
        ];
        
        return in_array($sectionKey, $expandedSections);
    }

    /**
     * Get validation rules for JavaScript
     */
    public function getValidationRulesForJs(): string
    {
        $jsRules = [];
        
        foreach ($this->validationRules as $field => $rule) {
            $jsRules[$field] = $this->convertLaravelRuleToJs($rule);
        }
        
        return json_encode($jsRules);
    }

    /**
     * Convert Laravel validation rule to JavaScript format
     */
    protected function convertLaravelRuleToJs(string $rule): array
    {
        $rules = explode('|', $rule);
        $jsRule = [];
        
        foreach ($rules as $r) {
            if ($r === 'required') {
                $jsRule['required'] = true;
            } elseif (str_starts_with($r, 'max:')) {
                $jsRule['maxLength'] = (int) substr($r, 4);
            } elseif (str_starts_with($r, 'min:')) {
                $jsRule['minLength'] = (int) substr($r, 4);
            } elseif ($r === 'email') {
                $jsRule['email'] = true;
            } elseif ($r === 'numeric') {
                $jsRule['numeric'] = true;
            } elseif (str_starts_with($r, 'in:')) {
                $jsRule['in'] = explode(',', substr($r, 3));
            }
        }
        
        return $jsRule;
    }

    /**
     * Get form action URL
     */
    public function getFormAction(): string
    {
        return route('profile.update');
    }

    /**
     * Get CSRF token
     */
    public function getCsrfToken(): string
    {
        return csrf_token();
    }

    /**
     * Check if component should be rendered
     */
    public function shouldRender(): bool
    {
        return $this->user !== null;
    }

    /**
     * Get the view / contents that represent the component
     */
    public function render(): View
    {
        if (!$this->shouldRender()) {
            return view('components.empty');
        }

        return view('components.profile-form', [
            'user' => $this->user,
            'fields' => $this->fields,
            'sections' => $this->getFieldSections(),
            'validationRules' => $this->getValidationRulesForJs(),
            'formData' => $this->formData,
            'formAction' => $this->getFormAction(),
            'csrfToken' => $this->getCsrfToken(),
            'errors' => Session::get('errors', collect()),
            'oldInput' => old()
        ]);
    }
}