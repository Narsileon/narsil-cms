# Structure

```text
.  # Narsil CMS root
├── database/  # Database files
│   └── migrations/  # Database migrations
├── docs/  # Documentation
│   └── commands/  # Command documentation
├── lang/  # Translations
│   ├── de/  # German translations
│   ├── en/  # English translations
│   └── fr/  # French translations
├── resources/  # Resources
│   ├── css/  # Stylesheets
│   ├── js/  # Alpine and Livewire browser integrations
│   │   ├── alpine/  # Alpine controllers
│   │   │   └── live-editor/  # Live Editor controller
│   │   └── live-editor/  # Live Editor preview bridge
│   │       └── core/  # Shared preview logic
│   └── views/  # Blade pages and components
│       ├── builder/  # Builder views
│       ├── components/  # Blade component groups
│       │   └── blocks/  # CMS feature blocks
│       ├── live-editor/  # Live Editor preview views
│       └── pages/  # CMS pages
│           ├── resources/  # Resource pages
│           └── summary/  # Summary pages
├── routes/  # HTTP routes
└── src/  # PHP source
    ├── Console/  # Console commands
    │   └── Commands/  # Console commands
    ├── Contracts/  # Contract definitions
    │   ├── Actions/  # Action contract definitions
    │   │   ├── Blocks/  # Block contract definitions
    │   │   ├── Elements/  # Element contract definitions
    │   │   ├── Fields/  # Field contract definitions
    │   │   ├── Footers/  # Footer contract definitions
    │   │   ├── Headers/  # Header contract definitions
    │   │   ├── Hosts/  # Host contract definitions
    │   │   ├── LiveEditor/  # Live editor contract definitions
    │   │   ├── Pages/  # Page contract definitions
    │   │   ├── Sites/  # Site contract definitions
    │   │   └── Templates/  # Template contract definitions
    │   ├── Forms/  # Form contract definitions
    │   │   └── LiveEditor/  # Live editor contract definitions
    │   ├── Menus/  # Menu contract definitions
    │   ├── Requests/  # Request contract definitions
    │   └── Resources/  # Resource contract definitions
    ├── Database/  # Database files
    │   ├── Factories/  # Eloquent model factories
    │   └── Seeders/  # Database seeders
    │       ├── Blocks/  # Default content block seeders
    │       └── Fields/  # Default content field seeders
    ├── Definitions/  # Resource definitions
    ├── Enums/  # Application enums
    │   ├── Forms/  # Form enums
    │   └── SEO/  # SEO enums
    ├── Http/  # HTTP request handling
    │   ├── Collections/  # HTTP collection classes
    │   ├── Controllers/  # HTTP controllers
    │   │   ├── LiveEditor/  # Live editor controllers
    │   │   ├── Pages/  # Page controllers
    │   │   ├── Sitemaps/  # Sitemaps controllers
    │   │   └── Sites/  # Site controllers
    │   │       └── Pages/  # Page controllers
    │   ├── Data/  # HTTP data objects
    │   │   └── Forms/  # Form data objects
    │   │       └── Inputs/  # Input data objects
    │   ├── Middleware/  # HTTP middleware
    │   └── Resources/  # HTTP response resources
    │       ├── Frontend/  # Extensible frontend page and layout resources
    │       ├── LiveEditor/  # Live editor HTTP resources
    │       ├── SitePages/  # Site pages HTTP resources
    │       └── Sites/  # Site HTTP resources
    ├── Implementations/  # Contract implementations
    │   ├── Actions/  # Action contract implementations
    │   │   ├── Blocks/  # Block contract implementations
    │   │   ├── Elements/  # Element contract implementations
    │   │   ├── Fields/  # Field contract implementations
    │   │   ├── Footers/  # Footer contract implementations
    │   │   ├── Headers/  # Header contract implementations
    │   │   ├── Hosts/  # Host contract implementations
    │   │   ├── LiveEditor/  # Live editor contract implementations
    │   │   ├── Pages/  # Page contract implementations
    │   │   ├── Sites/  # Site contract implementations
    │   │   └── Templates/  # Template contract implementations
    │   ├── Forms/  # Form contract implementations
    │   │   └── LiveEditor/  # Live editor contract implementations
    │   ├── Hooks/  # Lifecycle hooks
    │   │   ├── Footers/  # Footer hooks
    │   │   ├── Hosts/  # Host hooks
    │   │   └── Templates/  # Template hooks
    │   ├── Menus/  # Menu contract implementations
    │   ├── Requests/  # Request contract implementations
    │   ├── Resources/  # Resource contract implementations
    │   └── Tables/  # Table contract implementations
    ├── Jobs/  # Background jobs
    ├── Livewire/  # Livewire components
    ├── Models/  # Eloquent models
    │   ├── Collections/  # Collection models
    │   ├── Globals/  # Globals models
    │   ├── Hosts/  # Host models
    │   ├── Pages/  # Page models
    │   └── Sites/  # Site models
    ├── Observers/  # Eloquent model observers
    ├── Policies/  # Eloquent model policies
    ├── Providers/  # Laravel service providers
    ├── Services/  # Application services
    │   ├── LiveEditor/  # Live Editor services
    │   ├── Pages/  # Page services
    │   └── Sites/  # Site services
    ├── Support/  # Application support code
    │   └── Facades/  # Service facades
    ├── Traits/  # Shared traits
    └── View/  # Blade view components
        ├── Composers/  # View data composers
        └── Components/  # CMS component groups
            └── Blocks/  # CMS feature blocks
```
