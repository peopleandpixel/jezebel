# API Documentation: Jezebel

Jezebel provides several API endpoints for monitoring and integration.

## Authentication

Most API endpoints require an active session or specific roles. For WebRTC or external integrations, short-lived JWT tokens can be used (if configured).

## Monitoring API

### Get Active Channels
Returns a list of currently active channels on the Asterisk server.

- **URL**: `/api/monitoring/channels`
- **Method**: `GET`
- **Response**: `JSON`

**Example Response:**
```json
[
  {
    "channel": "PJSIP/6001-00000001",
    "callerid": "6001",
    "extension": "100",
    "state": "Up",
    "duration": "00:01:23"
  }
]
```

### Hangup Channel
Terminates an active channel.

- **URL**: `/api/monitoring/hangup`
- **Method**: `POST` (or `GET` with `channel` query param in current implementation)
- **Parameters**: 
    - `channel`: The channel ID to hang up.

### Transfer Channel
Transfers an active channel to another extension.

- **URL**: `/api/monitoring/transfer`
- **Method**: `POST` (or `GET` with params in current implementation)
- **Parameters**:
    - `channel`: The channel ID to transfer.
    - `exten`: The destination extension.

### Spy on Channel (Chanspy)
Allows an extension to listen in on an active channel.

- **URL**: `/api/monitoring/spy`
- **Method**: `POST` (or `GET` with params in current implementation)
- **Parameters**:
    - `channel`: The channel ID to spy on.
    - `extension`: The extension that will perform the spying.

## Provisioning API

### Device Provisioning
Returns the configuration for a specific device based on its MAC address.

- **URL**: `/provisioning/{mac}`
- **Method**: `GET`
- **Response**: `text/plain` (Configuration file content)

## Webhooks

Jezebel can send webhooks to external systems on various events (if configured in the Webhooks section of the UI).

### Event Types
- `call.start`: Triggered when a call begins.
- `call.end`: Triggered when a call ends.
- `extension.status`: Triggered when an extension changes state (online/offline).

### Payload Format
Webhooks are sent as `POST` requests with a `JSON` body:
```json
{
  "event": "call.start",
  "timestamp": "2023-10-27T10:00:00Z",
  "data": {
    "channel": "PJSIP/6001-00000001",
    "callerid": "6001"
  }
}
```
