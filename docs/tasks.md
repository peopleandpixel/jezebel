# Project Tasks: Jezebel

## Infrastructure & Core
- [x] Implement Database Connection (PDO) using DI container
- [x] Add Database Migration system (e.g., Phinx or custom)
- [x] Create a robust Configuration Management system
- [x] Implement a proper Middleware for Authentication and Authorization
- [x] Set up PHPUnit and write base tests for Infrastructure
- [x] Integrate Vite for frontend asset management (moving away from CDNs)

## Authentication & Security
- [x] Replace hardcoded credentials with database-backed user authentication
- [x] Implement Password Hashing (BCRYPT/ARGON2)
- [x] Add "Remember Me" functionality
- [x] Implement CSRF protection middleware
- [x] Add User Role management (RBAC)

## Asterisk Integration
- [x] Implement Asterisk Manager Interface (AMI) client
- [x] Implement Asterisk REST Interface (ARI) client
- [x] Create abstraction for reading/writing Asterisk configuration files (.conf)
- [x] Add AGI (Asterisk Gateway Interface) support for call control

## Features (Asterisk Management)
- [x] Extension Management (CRUD)
- [x] Trunk Configuration
- [x] Inbound Routes management
- [x] Outbound Routes management
- [x] Voicemail configuration
- [x] Call Detail Records (CDR) viewer
- [x] Live Call Monitoring (via AMI/ARI)
- [x] IVR (Interactive Voice Response) Builder
- [x] Call Queues (ACD) & Ring Groups
- [x] Time Conditions & Time Groups
- [x] Conference Bridge (ConfBridge) management
- [x] Music on Hold (MoH) management
- [x] PJSIP Advanced Settings (Transports, Wizards)
- [x] Blacklist / Call Screening

## Advanced Features
- [x] User Control Panel (UCP) for extension users
- [x] Multi-tenant support
- [x] WebRTC client integration
- [x] Call Recording management & player
- [x] Fax-to-Email support
- [x] API Webhooks for call events

## Dashboard & UI
- [x] Complete Dashboard with real-time statistics
- [x] Add System Status widget (CPU, RAM, Asterisk Uptime)
- [x] Implement Flash Messages for user feedback
- [x] Improve UI/UX with interactive components (Alpine.js or similar)
- [x] Add real-time active channel list to Dashboard
- [x] Interactive Dialplan visualizer
- [x] Multi-language support (I18n)

## Security & Maintenance
- [x] Fail2Ban integration & Monitoring
- [x] Firewall management (iptables/nftables)
- [x] Backup & Restore system (config + database)
- [x] Automated System Updates
- [x] Certificate Management (Let's Encrypt)
- [x] SNMP Monitoring support

## Documentation & Deployment
- [x] Write API Documentation (if applicable)
- [x] Create Installation Guide
- [x] Add Docker support for easy deployment
- [x] Setup CI/CD pipeline (GitHub Actions)

## Future Roadmap (Competitor Benchmarking)
### Modular Architecture
- [x] Implement `ModuleInterface` for external feature registration
- [x] Create `ModuleLoader` to boot modules from `/modules` directory
- [x] Support module-specific Phinx migrations

### Endpoint Management (EPM)
- [x] Create Provisioning Engine with Latte-based templates
- [x] Implement Extension-to-MAC mapping UI
- [x] Add support for common brands (Yealink, Cisco, Polycom)
- [x] DHCP Option 66 configuration generator

### Advanced Security
- [x] GeoIP integration (MaxMind) for IP-based firewalking
- [x] Visual blocking map for Dashboard
- [x] Short-lived JWT tokens for WebRTC/API extensions

### UX & Advanced Tooling
- [x] Global Search / Command Palette (Ctrl+K)
- [x] Visual Dialplan Renderer (Mermaid.js / Cytoscape.js)
- [x] Node-based Visual IVR Flow Builder
- [x] Live Channel Controls (Hangup, Transfer, Spy) in Dashboard
- [x] Built-in WebRTC Softphone for UCP
- [x] Bulk Import/Export (CSV/Excel) for Extensions and DIDs
