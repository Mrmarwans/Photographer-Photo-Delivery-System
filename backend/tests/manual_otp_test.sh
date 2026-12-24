#!/bin/bash

# Manual OTP Authentication Test Script
# This script tests the complete OTP authentication flow

API_URL="http://localhost:8000/api"
TEST_EMAIL="customer@example.com"

echo "==================================="
echo "OTP Authentication Manual Test"
echo "==================================="
echo ""

# Color codes
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Step 1: Request OTP
echo -e "${YELLOW}Step 1: Requesting OTP...${NC}"
REQUEST_RESPONSE=$(curl -s -X POST "$API_URL/customer/auth/request-otp" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"$TEST_EMAIL\"}")

echo "Response: $REQUEST_RESPONSE"
echo ""

if echo "$REQUEST_RESPONSE" | grep -q '"success":true'; then
  echo -e "${GREEN}✓ OTP request successful${NC}"
else
  echo -e "${RED}✗ OTP request failed${NC}"
  exit 1
fi

echo ""
echo -e "${YELLOW}Check your email or database for the OTP code${NC}"
echo ""

# Step 2: Check OTP in database
echo -e "${YELLOW}Step 2: Checking OTP in database...${NC}"
echo "Run this query in MySQL to see the OTP:"
echo ""
echo "SELECT email, expires_at, attempts, verified_at, created_at"
echo "FROM otp_verifications"
echo "WHERE email = '$TEST_EMAIL'"
echo "ORDER BY created_at DESC"
echo "LIMIT 1;"
echo ""

# Step 3: Verify OTP (requires manual input)
echo -e "${YELLOW}Step 3: Enter the 6-digit OTP to verify:${NC}"
read -p "OTP Code: " OTP_CODE

if [ -z "$OTP_CODE" ]; then
  echo -e "${RED}✗ No OTP entered. Test aborted.${NC}"
  exit 1
fi

VERIFY_RESPONSE=$(curl -s -X POST "$API_URL/customer/auth/verify-otp" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"$TEST_EMAIL\",\"otp\":\"$OTP_CODE\"}")

echo "Response: $VERIFY_RESPONSE"
echo ""

if echo "$VERIFY_RESPONSE" | grep -q '"success":true'; then
  echo -e "${GREEN}✓ OTP verification successful${NC}"
  
  # Extract token
  TOKEN=$(echo "$VERIFY_RESPONSE" | grep -o '"token":"[^"]*' | sed 's/"token":"//')
  echo ""
  echo -e "${GREEN}Token: $TOKEN${NC}"
  echo ""
  
  # Step 4: Test authenticated endpoint
  echo -e "${YELLOW}Step 4: Testing authenticated endpoint...${NC}"
  ME_RESPONSE=$(curl -s -X GET "$API_URL/customer/auth/me" \
    -H "Authorization: Bearer $TOKEN")
  
  echo "Response: $ME_RESPONSE"
  echo ""
  
  if echo "$ME_RESPONSE" | grep -q '"success":true'; then
    echo -e "${GREEN}✓ Authenticated request successful${NC}"
  else
    echo -e "${RED}✗ Authenticated request failed${NC}"
  fi
  
  # Step 5: Test logout
  echo ""
  echo -e "${YELLOW}Step 5: Testing logout...${NC}"
  LOGOUT_RESPONSE=$(curl -s -X POST "$API_URL/customer/auth/logout" \
    -H "Authorization: Bearer $TOKEN")
  
  echo "Response: $LOGOUT_RESPONSE"
  echo ""
  
  if echo "$LOGOUT_RESPONSE" | grep -q '"success":true'; then
    echo -e "${GREEN}✓ Logout successful${NC}"
  else
    echo -e "${RED}✗ Logout failed${NC}"
  fi
  
else
  echo -e "${RED}✗ OTP verification failed${NC}"
  exit 1
fi

echo ""
echo "==================================="
echo -e "${GREEN}All tests completed!${NC}"
echo "==================================="
