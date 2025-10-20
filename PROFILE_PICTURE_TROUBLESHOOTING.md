# Profile Picture Not Fetching - Complete Troubleshooting Guide

## 🔴 **Current Issue**

Your registration page shows:
- Default avatar (teal circle with person icon)
- Status: **"ℹ No profile picture available"** (blue badge)

This means Google is **not providing** the profile picture URL in the JWT token.

---

## ✅ **Fix Applied**

I've implemented a **URL construction fallback** in `google_signin_handler.php`:

```php
// If Google doesn't provide picture URL, construct it from Google ID
if (empty($profile_picture_url) && !empty($google_id)) {
    $profile_picture_url = "https://lh3.googleusercontent.com/a/{$google_id}=s400-c";
}
```

---

## 🧪 **Testing Steps**

### **Step 1: Clear Session & Sign In Again**

1. **Logout** from your current session
2. **Clear browser cache** (Ctrl+Shift+Delete)
3. **Sign in with Google** again
4. **Check registration page** - profile picture should now appear

---

### **Step 2: Check Error Logs**

After signing in, check your PHP error log for:

```
✅ GOOD:
Google Sign-In Handler: Profile Picture URL: https://lh3.googleusercontent.com/a/[ID]=s400-c
Google Sign-In Handler: Profile picture downloaded successfully: google_[ID]_[timestamp].jpg

❌ BAD:
Google Sign-In Handler: Profile Picture URL: NOT PROVIDED BY GOOGLE
Google Sign-In Handler: Profile picture download failed
```

---

### **Step 3: Use Test Page**

I've created a test page to help you debug:

1. **Navigate to:** `http://localhost/ckcmclinic/test_profile_picture.php`
2. **Sign in with Google** on main page first
3. **Check error logs** for your Google ID (look for `"sub"` in JWT payload)
4. **Paste Google ID** in test page
5. **Click "Generate Test URLs"**
6. **Test each URL** to see which one works
7. **Click "Test Download"** to verify download function

---

## 🔍 **Diagnosis Checklist**

### ✅ **Check 1: Google ID Extraction**
```bash
# In error log, look for:
Google Sign-In Handler: Full JWT Payload: {"sub":"123...","email":"..."}
```
- Copy the `"sub"` value (your Google ID)
- This is used to construct the profile picture URL

### ✅ **Check 2: Profile Picture URL**
```bash
# Should see one of these:
Picture URL: https://lh3.googleusercontent.com/a/[ID]=s400-c  ← Constructed
Picture URL: https://lh3.googleusercontent.com/[ID]           ← From Google
```

### ✅ **Check 3: Download Attempt**
```bash
# Should see:
Google Sign-In Handler: Attempting to download profile picture for Google ID: [ID]
Google Profile Picture: Starting download for Google ID: [ID]
```

### ✅ **Check 4: Download Success**
```bash
# Should see:
Google Profile Picture: SUCCESS on attempt #1 - File: google_[ID]_[timestamp].jpg, Size: [bytes] bytes
```

### ✅ **Check 5: File Exists**
```bash
# Check folder:
ls -la student_pic/google_*
```

---

## 🛠️ **Common Issues & Fixes**

### **Issue 1: "NOT PROVIDED BY GOOGLE"**
**Cause:** Google JWT doesn't include picture field  
**Fix:** ✅ Already applied (URL construction fallback)  
**Action:** Sign in again to test

### **Issue 2: "Download failed for Google ID"**
**Cause:** cURL can't download from Google  
**Fixes:**
- Check if cURL is enabled: `php -m | grep curl`
- Check firewall/proxy settings
- Verify `student_pic/` folder is writable: `chmod 755 student_pic/`

### **Issue 3: "File too small (likely error page)"**
**Cause:** Google returned error page instead of image  
**Fixes:**
- Google ID might be incorrect
- Profile picture might not exist for that account
- Try different URL format (use test page)

### **Issue 4: Profile picture shows but doesn't save**
**Cause:** Database insert issue  
**Fixes:**
- Check `save_google_registration.php` logs
- Verify `profile_picture` column in `student_tbl`
- Check for SQL errors in logs

---

## 📊 **Expected Flow**

```
1. User clicks "Sign in with Google"
   ↓
2. Google returns JWT token
   ↓
3. System extracts Google ID from token
   ↓
4. System checks if JWT has "picture" field
   ↓
5. If NO → Construct URL from Google ID ← NEW FIX
   ↓
6. Download profile picture using helper
   ↓
7. Try 5 different URL formats
   ↓
8. Validate downloaded image (size, integrity)
   ↓
9. Save filename to session
   ↓
10. Display on registration page with status
```

---

## 🎯 **Success Criteria**

After the fix, you should see:

### **On Registration Page:**
```
┌────────────────────────────────────┐
│    [Your Actual Profile Picture]   │
│      John Rafael Flores            │
│   📧 johnflores@ckcm.edu.ph       │
│                                    │
│ ✓ Profile picture fetched          │
│   successfully (GREEN)             │
└────────────────────────────────────┘
```

### **In Error Logs:**
```
Google Sign-In Handler: Picture URL not in JWT, constructed from Google ID
Google Sign-In Handler: Profile Picture URL: https://lh3.googleusercontent.com/a/[ID]=s400-c
Google Profile Picture: SUCCESS on attempt #1
```

### **In student_pic/ Folder:**
```
google_123456789_1737120000.jpg  (your actual file)
```

---

## 🚨 **If Still Not Working**

### **Option A: Manual Test**
1. Get your Google ID from error logs
2. Construct URL: `https://lh3.googleusercontent.com/a/[YOUR_GOOGLE_ID]=s400-c`
3. Open URL in browser
4. If image loads → download function issue
5. If image doesn't load → Google account has no profile picture

### **Option B: Use Test Page**
1. Go to `test_profile_picture.php`
2. Enter your Google ID
3. Test all URL formats
4. See which one works
5. Test download function

### **Option C: Check Google Account**
1. Go to https://myaccount.google.com/
2. Check if you have a profile picture set
3. If not, add one
4. Wait 5 minutes for Google to sync
5. Try signing in again

---

## 📝 **Files Modified**

1. **google_signin_handler.php** - Added URL construction fallback
2. **test_profile_picture.php** - NEW test/debug page
3. **GOOGLE_PROFILE_PICTURE_FIX.md** - Diagnosis document

---

## 🔄 **Next Steps**

1. ✅ **Logout** from current session
2. ✅ **Clear browser cache**
3. ✅ **Sign in with Google** again
4. ✅ **Check registration page** for profile picture
5. ✅ **Check error logs** for success messages
6. ✅ **Use test page** if still not working

---

**If profile picture still doesn't appear after these steps, use the test page to diagnose the exact issue!**
