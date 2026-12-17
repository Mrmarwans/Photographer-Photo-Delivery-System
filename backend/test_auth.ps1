# Authentication Testing Script for Windows PowerShell

Write-Host "================================" -ForegroundColor Cyan
Write-Host "Testing Authentication Endpoints" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
Write-Host ""

$API_URL = "http://localhost:8000/api"
$sessionCookies = $null

# Test 1: Register with weak password (should fail)
Write-Host "1. Testing Registration (should fail - weak password)..." -ForegroundColor Yellow
$registerBody = @{
    name = "New Photographer"
    email = "newphoto@example.com"
    password = "weak"
    password_confirmation = "weak"
} | ConvertTo-Json

try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/register" `
        -Method POST `
        -Headers @{"Content-Type"="application/json"; "Accept"="application/json"} `
        -Body $registerBody `
        -UseBasicParsing
    $response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 10
} catch {
    $_.Exception.Response.StatusCode
    $result = $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host $result
}
Write-Host ""

# Test 2: Login with valid credentials
Write-Host "2. Testing Login (valid credentials)..." -ForegroundColor Yellow
$loginBody = @{
    email = "photographer@example.com"
    password = "Password123!"
} | ConvertTo-Json

try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/login" `
        -Method POST `
        -Headers @{"Content-Type"="application/json"; "Accept"="application/json"} `
        -Body $loginBody `
        -SessionVariable sessionCookies `
        -UseBasicParsing
    $response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host "✓ Login successful" -ForegroundColor Green
} catch {
    Write-Host "✗ Login failed" -ForegroundColor Red
    $_.ErrorDetails.Message
}
Write-Host ""

# Test 3: Login with invalid credentials
Write-Host "3. Testing Login (invalid credentials)..." -ForegroundColor Yellow
$badLoginBody = @{
    email = "photographer@example.com"
    password = "wrongpassword"
} | ConvertTo-Json

try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/login" `
        -Method POST `
        -Headers @{"Content-Type"="application/json"; "Accept"="application/json"} `
        -Body $badLoginBody `
        -UseBasicParsing
} catch {
    $result = $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host $result
}
Write-Host ""

# Test 4: Get authenticated user (without auth - should fail)
Write-Host "4. Testing /me endpoint (without authentication - should fail)..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/me" `
        -Method GET `
        -Headers @{"Accept"="application/json"} `
        -UseBasicParsing
} catch {
    $result = $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host $result
}
Write-Host ""

# Test 5: Get authenticated user (with auth)
Write-Host "5. Testing /me endpoint (with authentication)..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/me" `
        -Method GET `
        -Headers @{"Accept"="application/json"} `
        -WebSession $sessionCookies `
        -UseBasicParsing
    $response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host "✓ Authenticated access successful" -ForegroundColor Green
} catch {
    Write-Host "✗ Authenticated access failed" -ForegroundColor Red
    $_.ErrorDetails.Message
}
Write-Host ""

# Test 6: Logout
Write-Host "6. Testing Logout..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/logout" `
        -Method POST `
        -Headers @{"Accept"="application/json"} `
        -WebSession $sessionCookies `
        -UseBasicParsing
    $response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host "✓ Logout successful" -ForegroundColor Green
} catch {
    Write-Host "✗ Logout failed" -ForegroundColor Red
    $_.ErrorDetails.Message
}
Write-Host ""

# Test 7: Try to access protected route after logout
Write-Host "7. Testing /me after logout (should fail)..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$API_URL/auth/me" `
        -Method GET `
        -Headers @{"Accept"="application/json"} `
        -WebSession $sessionCookies `
        -UseBasicParsing
} catch {
    $result = $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json -Depth 10
    Write-Host $result
}
Write-Host ""

Write-Host "================================" -ForegroundColor Cyan
Write-Host "Tests Complete" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
