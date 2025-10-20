# ✅ Simple Test Instructions - Profile Picture Download

## 🎯 Goal
Make sure the profile picture downloads successfully when a student signs in with their Google email.

---

## 📋 Testing Steps

### **Step 1: Clear Everything**
1. **Logout** from any current session
2. **Clear browser cache** (Ctrl+Shift+Delete)
3. **Close all browser tabs** for the clinic system

### **Step 2: Sign In with Google**
1. Go to: `http://localhost/ckcmclinic/index.php`
2. Click "Sign in with Google"
3. Select your @ckcm.edu.ph account
4. Complete the Google sign-in

### **Step 3: Check Error Logs Immediately**
Open your PHP error log and look for these sections:

#### ✅ **What SUCCESS Looks Like:**
```
=== GOOGLE SIGN-IN DEBUG ===
Email: johnflores@ckcm.edu.ph
Name: John Rafael Flores
Google ID: 123456789012345678901
Profile Picture URL from JWT: https://... OR NOT IN JWT
Final Profile Picture URL: https://lh3.googleusercontent.com/a/123456789012345678901=s400-c
=== END DEBUG ===

=== PROFILE PICTURE DOWNLOAD ATTEMPT ===
Google ID: 123456789012345678901
Picture URL: https://lh3.googleusercontent.com/a/123456789012345678901=s400-c

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🔽 STARTING PROFILE PICTURE DOWNLOAD
Google ID: 123456789012345678901
Original URL: https://lh3.googleusercontent.com/a/123456789012345678901=s400-c
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Google Profile Picture: Attempt #1 - URL: https://...
Google Profile Picture: SUCCESS on attempt #1 - File: google_123_1737120000.jpg, Size: 15234 bytes

✅ SUCCESS: Profile picture downloaded: google_123_1737120000.jpg
File should be at: student_pic/google_123_1737120000.jpg
=== END DOWNLOAD ATTEMPT ===
```

#### ❌ **What FAILURE Looks Like:**
```
=== PROFILE PICTURE DOWNLOAD ATTEMPT ===
Google ID: 123456789012345678901
Picture URL: https://lh3.googleusercontent.com/a/123456789012345678901=s400-c

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🔽 STARTING PROFILE PICTURE DOWNLOAD
...
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Google Profile Picture: Attempt #1 - URL: https://...
Google Profile Picture: FAILED attempt #1 - Reason: HTTP error code: 404

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
❌ ALL DOWNLOAD ATTEMPTS FAILED
Google ID: 123456789012345678901
Tried 5 different URL formats
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

❌ FAILED: Profile picture download failed
=== END DOWNLOAD ATTEMPT ===
```

### **Step 4: Check Registration Page**
After signing in, you'll be redirected to the registration page.

**Look for:**
- Profile picture at the top
- Status badge (green/yellow/blue)

### **Step 5: Check student_pic/ Folder**
Navigate to: `c:\Users\John Rafael\OneDrive\Documents\pm\htdocs\ckcmclinic\student_pic\`

**Look for file like:**
```
google_123456789012345678901_1737120000.jpg
```

---

## 🔍 Error Log Locations

### **XAMPP (Windows):**
```
C:\xampp\apache\logs\error.log
```

### **How to View:**
1. Open File Explorer
2. Navigate to the path above
3. Open `error.log` with Notepad or VS Code
4. Scroll to the bottom (newest logs)
5. Look for the sections marked with `===`

---

## 📊 Quick Checklist

- [ ] Logged out and cleared cache
- [ ] Signed in with Google (@ckcm.edu.ph)
- [ ] Checked error log for debug sections
- [ ] Saw "SUCCESS" message in logs
- [ ] Profile picture file exists in student_pic/
- [ ] Profile picture displays on registration page
- [ ] Status badge shows green "✓ Profile picture fetched successfully"

---

## 🚨 If Download Fails

### **Check 1: Google ID**
Make sure the Google ID is being extracted:
```
Google ID: 123456789012345678901  ← Should be a long number
```

### **Check 2: URL Construction**
Make sure URL is being constructed:
```
Final Profile Picture URL: https://lh3.googleusercontent.com/a/[ID]=s400-c
```

### **Check 3: cURL Errors**
Look for specific error messages:
- `HTTP error code: 404` → Profile picture doesn't exist
- `cURL execution failed` → Network/firewall issue
- `File too small` → Downloaded error page instead of image

### **Check 4: Folder Permissions**
Make sure `student_pic/` folder is writable:
```bash
# Windows (right-click folder → Properties → Security)
# Should have write permissions for Apache/PHP user
```

---

## 📝 What to Send Me

If it's still not working, send me:

1. **Error log section** (copy the parts between `===`)
2. **Screenshot** of registration page
3. **List of files** in `student_pic/` folder
4. **Your Google ID** (from error log)

---

## ✅ Expected Final Result

**On Registration Page:**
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

**In student_pic/ Folder:**
```
google_123456789012345678901_1737120000.jpg  ← Your profile picture
```

**In Database (after completing registration):**
```
profile_picture: google_123456789012345678901_1737120000.jpg
```

---

**Start testing now!** 🚀
