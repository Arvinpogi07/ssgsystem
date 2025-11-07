# Google OAuth Setup Instructions

## Prerequisites
1. A Google Account
2. Access to Google Cloud Console

## Setup Steps

### 1. Create a Google Cloud Project
1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the Google+ API (required for OAuth)

### 2. Configure OAuth Consent Screen
1. In the Google Cloud Console, navigate to "APIs & Services" > "OAuth consent screen"
2. Select "External" user type (or "Internal" if you're using a Google Workspace account)
3. Fill in the required fields:
   - App name: OMSC SSG Platform
   - User support email: Your email
   - Developer contact information: Your email
4. Add the following scopes:
   - ./auth/userinfo.email
   - ./auth/userinfo.profile
5. Save the consent screen

### 3. Create OAuth 2.0 Credentials
1. Navigate to "APIs & Services" > "Credentials"
2. Click "Create Credentials" > "OAuth client ID"
3. Select "Web application" as the application type
4. Set the name to "OMSC SSG Platform"
5. Add the following authorized redirect URIs:
   - http://localhost/google_callback.php
   - http://127.0.0.1/google_callback.php
   - (Add your production domain when deploying)
6. Click "Create"
7. Save the Client ID and Client Secret

### 4. Configure the Application
1. Open `includes/google_auth.php`
2. Replace `YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com` with your actual Client ID
3. Replace `YOUR_GOOGLE_CLIENT_SECRET` with your actual Client Secret

### 5. Test the Integration
1. Visit the login page
2. Click the "Sign in with Google" button
3. You should be redirected to Google's OAuth screen
4. After authentication, you'll either be logged in or redirected to the registration form

## Troubleshooting
- Make sure curl is enabled in your PHP installation
- Ensure your redirect URIs exactly match what you configured in Google Cloud Console
- Check that your Google Cloud project has the Google+ API enabled