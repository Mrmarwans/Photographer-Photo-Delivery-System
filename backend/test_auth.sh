#!/bin/bash

echo "================================"
echo "Testing Authentication Endpoints"
echo "================================"
echo ""

API_URL="http://localhost:8000/api"

# Test 1: Register new photographer
echo "1. Testing Registration (should fail - weak password)..."
curl -s -X POST "$API_URL/auth/register" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "New Photographer",
    "email": "newphoto@example.com",
    "password": "weak",
    "password_confirmation": "weak"
  }' | jq
echo ""

# Test 2: Login with valid credentials
echo "2. Testing Login (valid credentials)..."
LOGIN_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -c cookies.txt \
  -d '{
    "email": "photographer@example.com",
    "password": "Password123!"
  }')
echo "$LOGIN_RESPONSE" | jq
echo ""

# Test 3: Login with invalid credentials
echo "3. Testing Login (invalid credentials)..."
curl -s -X POST "$API_URL/auth/login" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "photographer@example.com",
    "password": "wrongpassword"
  }' | jq
echo ""

# Test 4: Get authenticated user (without auth - should fail)
echo "4. Testing /me endpoint (without authentication - should fail)..."
curl -s -X GET "$API_URL/auth/me" \
  -H "Accept: application/json" | jq
echo ""

# Test 5: Get authenticated user (with auth)
echo "5. Testing /me endpoint (with authentication)..."
curl -s -X GET "$API_URL/auth/me" \
  -H "Accept: application/json" \
  -b cookies.txt | jq
echo ""

# Test 6: Access photographer route (with auth)
echo "6. Testing photographer-only route protection..."
curl -s -X GET "$API_URL/health" \
  -H "Accept: application/json" \
  -b cookies.txt | jq
echo ""

# Test 7: Logout
echo "7. Testing Logout..."
curl -s -X POST "$API_URL/auth/logout" \
  -H "Accept: application/json" \
  -b cookies.txt \
  -c cookies.txt | jq
echo ""

# Test 8: Try to access protected route after logout
echo "8. Testing /me after logout (should fail)..."
curl -s -X GET "$API_URL/auth/me" \
  -H "Accept: application/json" \
  -b cookies.txt | jq
echo ""

# Cleanup
rm -f cookies.txt

echo "================================"
echo "Tests Complete"
echo "================================"
