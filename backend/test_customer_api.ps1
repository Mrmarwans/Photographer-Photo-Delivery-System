# Customer Management API Testing Script

Write-Host "================================" -ForegroundColor Cyan
Write-Host "Testing Customer Management API" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
Write-Host ""

$API_URL = "http://localhost:8000/api"
$customerId = $null

# Login first
Write-Host "1. Logging in as photographer..." -ForegroundColor Yellow
$loginBody = @{
    email = "photographer@example.com"
    password = "Password123!"
} | ConvertTo-Json

try {
    $loginResponse = Invoke-RestMethod -Uri "$API_URL/auth/login" `
        -Method POST `
        -Headers @{"Content-Type"="application/json"; "Accept"="application/json"} `
        -Body $loginBody
    
    $token = $loginResponse.data.access_token
    Write-Host "Login successful" -ForegroundColor Green
    Write-Host ""
} catch {
    Write-Host "Login failed" -ForegroundColor Red
    exit 1
}

# Test 1: Create Customer
Write-Host "2. Creating a new customer..." -ForegroundColor Yellow
$randomEmail = "customer_$(Get-Random)@example.com"
$customerBody = @{
    name = "Test Customer $(Get-Random -Maximum 1000)"
    email = $randomEmail
    password = "MyV3ryStr0ng&P@ssw0rd!$(Get-Random)"
    phone = "+1234567890"
} | ConvertTo-Json

try {
    $createResponse = Invoke-RestMethod -Uri "$API_URL/photographer/customers" `
        -Method POST `
        -Headers @{
            "Authorization" = "Bearer $token"
            "Content-Type" = "application/json"
            "Accept" = "application/json"
        } `
        -Body $customerBody
    
    Write-Host "Customer created successfully" -ForegroundColor Green
    $customerId = $createResponse.data.id
    Write-Host "Customer ID: $customerId" -ForegroundColor Gray
    $createResponse.data | ConvertTo-Json -Depth 5
    Write-Host ""
} catch {
    Write-Host "Failed to create customer" -ForegroundColor Red
    if ($_.ErrorDetails.Message) {
        $_.ErrorDetails.Message
    }
    Write-Host ""
}

# Test 2: List Customers
Write-Host "3. Listing all customers..." -ForegroundColor Yellow
try {
    $listResponse = Invoke-RestMethod -Uri "$API_URL/photographer/customers" `
        -Method GET `
        -Headers @{
            "Authorization" = "Bearer $token"
            "Accept" = "application/json"
        }
    
    Write-Host "Customers retrieved successfully" -ForegroundColor Green
    Write-Host "Total customers: $($listResponse.data.pagination.total)" -ForegroundColor Gray
    Write-Host ""
} catch {
    Write-Host "Failed to list customers" -ForegroundColor Red
    Write-Host ""
}

Write-Host "================================" -ForegroundColor Cyan
Write-Host "Tests Complete" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
