<?php

namespace App\Exceptions;

use Exception;

/**
 * Google Drive Integration Exception
 * 
 * Tamil: Google Drive-ல் வரும் பிழைகளை handle செய்ய
 * Purpose: Specific exception for Google Drive operations
 * - OAuth connection failures
 * - API request errors
 * - Token refresh issues
 * - File upload/download errors
 */
class GoogleDriveException extends Exception
{
    /**
     * Create a new Google Drive exception
     * 
     * @param string $message Error message (பிழை செய்தி)
     * @param int $code Error code (பிழை குறியீடு)
     * @param \Throwable|null $previous Previous exception (முந்தைய பிழை)
     */
    public function __construct(
        string $message = 'Google Drive operation failed',
        int $code = 500,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * OAuth connection error
     * Tamil: Google-உடன் connection பண்ண முடியல
     */
    public static function connectionFailed(string $reason = ''): self
    {
        $message = 'Failed to connect to Google Drive';
        if ($reason) {
            $message .= ': ' . $reason;
        }
        
        return new self($message, 503);
    }

    /**
     * Token refresh error
     * Tamil: Access token-ஐ refresh பண்ண முடியல
     */
    public static function tokenRefreshFailed(): self
    {
        return new self(
            'Failed to refresh Google Drive access token. Please reconnect your account.',
            401
        );
    }

    /**
     * Invalid credentials error
     * Tamil: Google credentials தவறா இருக்கு
     */
    public static function invalidCredentials(): self
    {
        return new self(
            'Invalid Google Drive credentials. Please check your configuration.',
            401
        );
    }

    /**
     * API request error
     * Tamil: Google Drive API request fail ஆச்சு
     */
    public static function apiRequestFailed(string $operation, string $reason = ''): self
    {
        $message = "Google Drive API operation '{$operation}' failed";
        if ($reason) {
            $message .= ': ' . $reason;
        }
        
        return new self($message, 500);
    }

    /**
     * Folder creation error
     * Tamil: Drive-ல் folder உருவாக்க முடியல
     */
    public static function folderCreationFailed(string $folderName): self
    {
        return new self(
            "Failed to create folder '{$folderName}' in Google Drive",
            500
        );
    }

    /**
     * File upload error
     * Tamil: File upload பண்ண முடியல
     */
    public static function fileUploadFailed(string $filename): self
    {
        return new self(
            "Failed to upload file '{$filename}' to Google Drive",
            500
        );
    }

    /**
     * No connection found error
     * Tamil: Photographer-ன் Google Drive connection இல்ல
     */
    public static function notConnected(): self
    {
        return new self(
            'Google Drive is not connected. Please connect your account first.',
            403
        );
    }
}
