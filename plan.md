# Nextcloud API Extension - User Table Search Plan

## Overview
This plan outlines the implementation of a Nextcloud app that extends the REST API to provide advanced search capabilities for user tables. The app will allow authorized clients to perform complex queries on user data while respecting Nextcloud's security and privacy standards.

## Project Structure

```
nextcloud-api-ext/
├── appinfo/
│   ├── info.xml          # App metadata and configuration
│   ├── routes.php        # API route definitions
│   └── database.xml      # Database schema definitions (if needed)
├── lib/
│   ├── Controller/
│   │   └── SearchApiController.php    # Main API controller
│   ├── Service/
│   │   ├── UserSearchService.php      # Business logic for user searches
│   │   └── PermissionService.php      # Permission validation service
│   ├── Db/
│   │   └── UserSearchMapper.php       # Database access layer
│   └── AppInfo/
│       └── Application.php            # App bootstrap
├── templates/           # Admin interface templates (optional)
├── js/                 # Frontend JavaScript (if admin UI needed)
├── css/                # Stylesheets (if admin UI needed)
├── tests/              # Unit and integration tests
│   ├── Unit/
│   └── Integration/
└── composer.json       # PHP dependencies
```

## Implementation Phases

### Phase 1: Project Setup and Basic Structure
- [ ] Initialize Nextcloud app structure
- [ ] Create `appinfo/info.xml` with app metadata
- [ ] Set up basic routing in `appinfo/routes.php`
- [ ] Create application bootstrap class
- [ ] Configure composer dependencies

### Phase 2: Core API Controller
- [ ] Implement `SearchApiController` with basic endpoints:
  - `GET /apps/nextcloud-api-ext/api/v1/users/search` - Main search endpoint
  - `GET /apps/nextcloud-api-ext/api/v1/users/count` - Count matching users
  - `GET /apps/nextcloud-api-ext/api/v1/users/fields` - Available search fields
- [ ] Add request validation and parameter parsing
- [ ] Implement proper HTTP status codes and error handling
- [ ] Add API documentation comments

### Phase 3: Search Service Implementation
- [ ] Create `UserSearchService` with search capabilities:
  - Basic text search across user fields (displayname, email, phone)
  - Phone number search with normalization and partial matching
  - Advanced filtering (by groups, last login, creation date, etc.)
  - Sorting and pagination support
  - Field selection for response optimization
- [ ] Implement search query builder with SQL injection protection
- [ ] Add caching layer for frequently used queries
- [ ] Support for wildcard and regex searches (where safe)

### Phase 4: Security and Permissions
- [ ] Implement `PermissionService` for access control:
  - Admin-only access by default
  - Configurable permission levels
  - API key authentication support
  - Rate limiting implementation
- [ ] Add CSRF protection
- [ ] Implement request logging and audit trail
- [ ] Data privacy compliance (GDPR considerations)

### Phase 5: Database Integration
- [ ] Create `UserSearchMapper` for database operations
- [ ] Optimize database queries with proper indexing
- [ ] Support for custom user fields/metadata
- [ ] Phone number indexing and normalization for efficient searches
- [ ] Handle large datasets efficiently with streaming responses
- [ ] Database connection pooling and optimization

### Phase 6: Configuration and Admin Interface
- [ ] Create admin settings panel for:
  - Enabling/disabling API endpoints
  - Configuring search permissions
  - Setting rate limits
  - Managing API keys
- [ ] Add configuration validation
- [ ] Implement settings persistence

### Phase 7: Testing and Documentation
- [ ] Unit tests for all service classes
- [ ] Integration tests for API endpoints
- [ ] Performance testing with large user datasets
- [ ] API documentation with OpenAPI/Swagger
- [ ] User manual and installation guide

## Technical Specifications

### API Endpoints

#### 1. User Search Endpoint
```
GET /apps/nextcloud-api-ext/api/v1/users/search
```

**Parameters:**
- `query` (string): Search term for user fields
- `fields` (array): Specific fields to search in (displayname, email, phone, etc.)
- `groups` (array): Filter by user groups
- `enabled` (boolean): Filter by account status
- `lastLogin` (string): Filter by last login date range
- `phone` (string): Search by phone number (supports partial matching)
- `limit` (int): Number of results per page (default: 25, max: 100)
- `offset` (int): Pagination offset
- `sort` (string): Sort field (displayname, email, phone, lastLogin)
- `order` (string): Sort order (asc, desc)

**Response:**
```json
{
  "users": [
    {
      "uid": "user123",
      "displayName": "John Doe",
      "email": "john@example.com",
      "phone": "+1-555-0123",
      "enabled": true,
      "lastLogin": "2024-01-15T10:30:00Z",
      "groups": ["users", "editors"]
    }
  ],
  "total": 150,
  "limit": 25,
  "offset": 0
}
```

#### 2. User Count Endpoint
```
GET /apps/nextcloud-api-ext/api/v1/users/count
```
Returns count of users matching search criteria without full user data.

#### 3. Available Fields Endpoint
```
GET /apps/nextcloud-api-ext/api/v1/users/fields
```
Returns list of searchable user fields and their types.

### Phone Number Search Implementation

The phone search functionality will include:

1. **Phone Number Normalization:**
   - Strip formatting characters (spaces, dashes, parentheses)
   - Handle international prefixes (+1, 001, etc.)
   - Store normalized version for efficient searching
   - Support multiple phone number formats

2. **Search Capabilities:**
   - Exact phone number matching
   - Partial number matching (last 4 digits, area code, etc.)
   - International format support
   - Fuzzy matching for similar numbers

3. **Database Schema:**
   - `phone_raw` field: Original user-entered format
   - `phone_normalized` field: Cleaned format for searching
   - Index on `phone_normalized` for performance

4. **Privacy Considerations:**
   - Configurable phone number visibility
   - Respect user privacy settings
   - Optional phone number masking in responses

### Security Considerations

1. **Authentication:**
   - Require admin privileges by default
   - Support API key authentication for programmatic access
   - Implement OAuth2 support for third-party integrations

2. **Authorization:**
   - Configurable permission levels (admin, group admin, user)
   - Field-level access control
   - Query complexity limits

3. **Data Protection:**
   - Respect user privacy settings
   - GDPR-compliant data handling
   - Audit logging for all API access
   - Data anonymization options

4. **Rate Limiting:**
   - Per-user rate limits
   - Per-IP rate limits
   - Query complexity scoring

### Performance Optimizations

1. **Database:**
   - Proper indexing on searchable fields (including phone numbers)
   - Phone number normalization for consistent searching
   - Query optimization and caching
   - Connection pooling
   - Read replicas for heavy search loads

2. **Caching:**
   - Redis/Memcached integration
   - Query result caching
   - Field metadata caching
   - Smart cache invalidation

3. **Response Optimization:**
   - Lazy loading of user data
   - Compressed responses
   - Streaming for large datasets
   - Configurable response fields

## Dependencies

### PHP Dependencies (composer.json)
```json
{
  "require": {
    "php": "^8.1",
    "doctrine/dbal": "^3.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^9.0",
    "psalm/phar": "^5.0"
  }
}
```

### Nextcloud Requirements
- Nextcloud 25+ (for latest API features)
- PHP 8.1+
- Database: MySQL 8.0+/PostgreSQL 12+/SQLite 3.8+

## Configuration Options

The app will provide these configuration options in the admin interface:

1. **API Access:**
   - Enable/disable API endpoints
   - Allowed user groups
   - API key management

2. **Search Settings:**
   - Maximum results per query
   - Searchable fields configuration
   - Query timeout limits

3. **Security:**
   - Rate limiting configuration
   - Audit logging level
   - CORS settings

4. **Performance:**
   - Cache settings
   - Database connection limits
   - Response compression

## Installation and Deployment

1. **Manual Installation:**
   - Clone repository to Nextcloud apps directory
   - Run `composer install`
   - Enable app through admin interface

2. **App Store Distribution:**
   - Package for Nextcloud App Store
   - Automated testing and validation
   - Version management

3. **Docker Support:**
   - Dockerfile for development
   - Docker Compose with Nextcloud
   - Environment configuration

## Monitoring and Maintenance

1. **Logging:**
   - Structured logging with context
   - Performance metrics
   - Error tracking and alerting

2. **Health Checks:**
   - Database connectivity
   - Cache performance
   - API response times

3. **Updates:**
   - Database migration scripts
   - Backward compatibility
   - Configuration migration

## Success Criteria

- [ ] API responses under 200ms for typical queries
- [ ] Support for 10,000+ concurrent users
- [ ] 100% test coverage for core functionality
- [ ] Security audit compliance
- [ ] GDPR compliance certification
- [ ] Comprehensive API documentation
- [ ] Easy installation and configuration

## Timeline Estimate

- **Phase 1-2:** 1-2 weeks (Basic structure and API)
- **Phase 3:** 2-3 weeks (Search implementation)
- **Phase 4:** 2 weeks (Security and permissions)
- **Phase 5:** 1-2 weeks (Database optimization)
- **Phase 6:** 1 week (Admin interface)
- **Phase 7:** 2 weeks (Testing and documentation)

**Total Estimated Time:** 9-12 weeks

## Risk Mitigation

1. **Performance Risks:**
   - Early performance testing
   - Database query optimization
   - Caching strategy implementation

2. **Security Risks:**
   - Security audit during development
   - Penetration testing
   - Regular dependency updates

3. **Compatibility Risks:**
   - Multi-version Nextcloud testing
   - Database compatibility testing
   - PHP version compatibility

This plan provides a comprehensive roadmap for implementing a robust, secure, and performant Nextcloud app for extended user table search capabilities.
