# CKCM Clinic - Print Format Documentation

## 📄 Overview

The print format system provides a professional, reusable template for generating printable documents and reports in the CKCM Clinic system.

---

## 📁 Files Created

### 1. **print_format.php**
- **Purpose:** Reusable print template with CSS and JavaScript
- **Location:** `nurse/print_format.php`
- **Contains:**
  - Professional print CSS styles
  - Print document HTML structure
  - JavaScript helper functions

### 2. **print_format_example.php**
- **Purpose:** Complete working example
- **Location:** `nurse/print_format_example.php`
- **Shows:** How to integrate the print format into your pages

---

## 🎨 Print Format Features

### **Professional Header**
- School logo
- Republic of the Philippines
- CHRIST THE KING COLLEGE DE MARANDING INC.
- School address
- Document title
- Subtitle/date range

### **Summary Section (Optional)**
- Key statistics table
- Report metadata
- Generated date/time

### **Main Content Area**
- Flexible content insertion
- Table support
- Multiple sections

### **Signature Block**
- Prepared by section
- Signature line
- Title/position

### **Footer (Optional)**
- Additional information
- Confidentiality notice

---

## 🚀 Quick Start

### **Step 1: Include the Print Format**

```php
<?php include 'print_format.php'; ?>
```

### **Step 2: Add Print Button**

```html
<button onclick="generateAndPrint()">
    <i class="fas fa-print"></i> Print Report
</button>
```

### **Step 3: Initialize and Print**

```javascript
function generateAndPrint() {
    const config = {
        title: 'Your Report Title',
        subtitle: 'Date Range: Jan 1 - Jan 31, 2025',
        summary: {
            'Total Records': '150',
            'Report Generated': 'October 13, 2025'
        },
        content: '<p>Your content here</p>',
        signature: {
            name: 'Scarlet Marinduque',
            title: 'School Nurse'
        }
    };
    
    initPrintDocument(config);
    printDocument();
}
```

---

## 📚 API Reference

### **initPrintDocument(config)**

Initialize the print document with your data.

**Parameters:**
```javascript
{
    title: string,           // Document title (required)
    subtitle: string,        // Subtitle HTML (optional)
    summary: object,         // Key-value pairs for summary table (optional)
    content: string,         // Main content HTML (required)
    signature: {             // Signature info (optional)
        name: string,
        title: string
    },
    footer: string          // Footer text (optional)
}
```

**Example:**
```javascript
initPrintDocument({
    title: 'Monthly Clinic Report',
    subtitle: 'January 2025<br><span>01/01/2025 - 01/31/2025</span>',
    summary: {
        'Total Visits': '150',
        'Total Medicines Used': '45',
        'Report Generated': 'October 13, 2025'
    },
    content: generateTableContent(),
    signature: {
        name: 'Scarlet Marinduque',
        title: 'School Nurse'
    },
    footer: 'Confidential Document'
});
```

---

### **printDocument()**

Trigger the browser print dialog.

**Usage:**
```javascript
printDocument();
```

**What it does:**
1. Shows the print document
2. Opens print dialog
3. Hides print document after printing

---

### **previewPrintDocument()**

Show print preview on screen (without printing).

**Usage:**
```javascript
previewPrintDocument();
```

---

### **hidePrintPreview()**

Hide the print preview.

**Usage:**
```javascript
hidePrintPreview();
```

---

### **generatePrintTable(headers, rows, title)**

Generate HTML table for print content.

**Parameters:**
- `headers` (Array): Column headers
- `rows` (Array of Arrays): Table data
- `title` (String, optional): Section title

**Example:**
```javascript
const headers = ['Student Name', 'Date', 'Complaint'];
const rows = [
    ['John Doe', '10/13/2025', 'Headache'],
    ['Jane Smith', '10/13/2025', 'Fever']
];

const tableHTML = generatePrintTable(headers, rows, 'Clinic Visits');
```

**Returns:**
```html
<div class="print-section-title">Clinic Visits</div>
<table class="print-table">
    <thead>
        <tr><th>Student Name</th><th>Date</th><th>Complaint</th></tr>
    </thead>
    <tbody>
        <tr><td>John Doe</td><td>10/13/2025</td><td>Headache</td></tr>
        <tr><td>Jane Smith</td><td>10/13/2025</td><td>Fever</td></tr>
    </tbody>
</table>
```

---

## 💡 Usage Examples

### **Example 1: Simple Report**

```javascript
function printSimpleReport() {
    initPrintDocument({
        title: 'Daily Clinic Report',
        content: '<p>Total visits today: 25</p>'
    });
    printDocument();
}
```

---

### **Example 2: Report with Summary**

```javascript
function printReportWithSummary() {
    initPrintDocument({
        title: 'Weekly Medicine Usage',
        subtitle: 'Week of October 7-13, 2025',
        summary: {
            'Total Medicines Dispensed': '120',
            'Most Used Medicine': 'Paracetamol',
            'Report Generated': new Date().toLocaleString()
        },
        content: '<p>Detailed usage data...</p>'
    });
    printDocument();
}
```

---

### **Example 3: Table Report**

```javascript
function printTableReport() {
    const headers = ['Medicine', 'Quantity', 'Date'];
    const rows = [
        ['Paracetamol', '50', '10/13/2025'],
        ['Biogesic', '30', '10/13/2025']
    ];
    
    const tableHTML = generatePrintTable(headers, rows, 'Medicine Dispensed');
    
    initPrintDocument({
        title: 'Medicine Dispensing Report',
        content: tableHTML
    });
    printDocument();
}
```

---

### **Example 4: Multiple Sections**

```javascript
function printMultiSectionReport() {
    let content = '';
    
    // Section 1: Clinic Visits
    content += generatePrintTable(
        ['Student', 'Time', 'Complaint'],
        [['John Doe', '9:00 AM', 'Headache']],
        'Clinic Visits'
    );
    
    // Section 2: Medicine Usage
    content += generatePrintTable(
        ['Medicine', 'Quantity'],
        [['Paracetamol', '10']],
        'Medicine Usage'
    );
    
    initPrintDocument({
        title: 'Daily Comprehensive Report',
        subtitle: 'October 13, 2025',
        content: content
    });
    printDocument();
}
```

---

### **Example 5: With PHP Data**

```php
<!-- In your PHP file -->
<?php
$visits = [
    ['name' => 'John Doe', 'date' => '10/13/2025', 'complaint' => 'Headache'],
    ['name' => 'Jane Smith', 'date' => '10/13/2025', 'complaint' => 'Fever']
];
?>

<script>
function printVisitsReport() {
    const headers = ['Student Name', 'Date', 'Chief Complaint'];
    const rows = [
        <?php foreach ($visits as $visit): ?>
        [
            '<?php echo htmlspecialchars($visit['name']); ?>',
            '<?php echo $visit['date']; ?>',
            '<?php echo htmlspecialchars($visit['complaint']); ?>'
        ],
        <?php endforeach; ?>
    ];
    
    const content = generatePrintTable(headers, rows, 'Clinic Visits');
    
    initPrintDocument({
        title: 'Clinic Visits Report',
        subtitle: 'October 13, 2025',
        summary: {
            'Total Visits': '<?php echo count($visits); ?>',
            'Report Generated': '<?php echo date('F j, Y, g:i a'); ?>'
        },
        content: content
    });
    printDocument();
}
</script>
```

---

## 🎨 CSS Classes

### **Print Document Classes**

| Class | Purpose |
|-------|---------|
| `.print-document` | Main container |
| `.print-title` | Document title |
| `.print-subtitle` | Subtitle/date range |
| `.print-section-title` | Section headers |
| `.print-table` | Data tables |
| `.print-info-table` | Summary tables |
| `.print-section` | Content sections |
| `.print-footer` | Footer text |
| `.signature-block` | Signature area |

---

## 📐 Print Layout

```
┌─────────────────────────────────────────┐
│  [Logo]  SCHOOL NAME & ADDRESS          │
│          Document Title                 │
│          Subtitle                       │
├─────────────────────────────────────────┤
│  Report Summary Table                   │
├─────────────────────────────────────────┤
│  Section 1: Title                       │
│  [Table or Content]                     │
├─────────────────────────────────────────┤
│  Section 2: Title                       │
│  [Table or Content]                     │
├─────────────────────────────────────────┤
│                                         │
│  Prepared by:                           │
│  _________________                      │
│  Name                                   │
│  Title                                  │
└─────────────────────────────────────────┘
```

---

## 🔧 Customization

### **Change Signature**

```javascript
signature: {
    name: 'Your Name',
    title: 'Your Position'
}
```

### **Custom Footer**

```javascript
footer: 'Custom footer text here'
```

### **Custom Content**

```javascript
content: `
    <div class="custom-section">
        <h3>Custom Section</h3>
        <p>Your custom HTML content</p>
    </div>
`
```

---

## 🖨️ Print Behavior

### **What Happens When You Print:**

1. Print document becomes visible
2. All other page content is hidden
3. Browser print dialog opens
4. User can:
   - Select printer
   - Choose page range
   - Adjust settings
5. After printing/canceling, document is hidden again

### **Print CSS Features:**

- ✅ Hides navigation, sidebar, buttons
- ✅ Shows only print document
- ✅ Professional formatting
- ✅ Page break control
- ✅ Proper margins and spacing

---

## 🎯 Best Practices

### **1. Data Preparation**
```javascript
// ✅ Good: Prepare data before printing
const data = prepareReportData();
initPrintDocument(data);
printDocument();

// ❌ Bad: Inline data preparation
printDocument(); // Data not ready!
```

### **2. Error Handling**
```javascript
function safePrint() {
    try {
        const config = prepareConfig();
        initPrintDocument(config);
        printDocument();
    } catch (error) {
        console.error('Print error:', error);
        alert('Failed to generate print document');
    }
}
```

### **3. Loading States**
```javascript
function printWithLoading() {
    showLoadingSpinner();
    
    setTimeout(() => {
        initPrintDocument(config);
        hideLoadingSpinner();
        printDocument();
    }, 100);
}
```

---

## 🐛 Troubleshooting

### **Issue: Print document not showing**
**Solution:** Check if `print_format.php` is included:
```php
<?php include 'print_format.php'; ?>
```

### **Issue: Styles not applying**
**Solution:** Ensure CSS variables are defined in your main CSS:
```css
:root {
    --color1: #007B83;
}
```

### **Issue: Content not rendering**
**Solution:** Check browser console for JavaScript errors

### **Issue: Logo not showing**
**Solution:** Verify logo path:
```html
<img src="../system_images/ckcm_logo.png" alt="Logo">
```

---

## 📝 Integration Checklist

- [ ] Include `print_format.php` in your page
- [ ] Add print button to UI
- [ ] Create print function with config
- [ ] Test with sample data
- [ ] Verify all sections display correctly
- [ ] Test print preview
- [ ] Test actual printing
- [ ] Check page breaks
- [ ] Verify signature and footer

---

## 🎓 Complete Integration Example

```php
<?php
// Your page header
require '../config/db_connect.php';
session_start();

// Fetch your data
$data = fetchReportData();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Report</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <h2>My Report</h2>
        
        <!-- Print Button -->
        <button onclick="printMyReport()">
            <i class="fas fa-print"></i> Print
        </button>
        
        <!-- Your content -->
        <div id="reportContent">
            <!-- Display your data here -->
        </div>
    </div>
    
    <!-- Include print format -->
    <?php include 'print_format.php'; ?>
    
    <script>
        function printMyReport() {
            // Prepare table
            const headers = ['Column 1', 'Column 2'];
            const rows = [
                <?php foreach ($data as $row): ?>
                ['<?php echo $row['col1']; ?>', '<?php echo $row['col2']; ?>'],
                <?php endforeach; ?>
            ];
            
            const content = generatePrintTable(headers, rows, 'My Data');
            
            // Configure print document
            initPrintDocument({
                title: 'My Report Title',
                subtitle: 'Generated on <?php echo date('F j, Y'); ?>',
                summary: {
                    'Total Records': '<?php echo count($data); ?>',
                    'Report Date': '<?php echo date('F j, Y, g:i a'); ?>'
                },
                content: content,
                signature: {
                    name: 'Scarlet Marinduque',
                    title: 'School Nurse'
                }
            });
            
            // Print
            printDocument();
        }
    </script>
</body>
</html>
```

---

## 📞 Support

For questions or issues with the print format system, contact the development team or refer to the example file: `print_format_example.php`

---

**Created:** October 13, 2025  
**Version:** 1.0  
**Author:** CKCM Clinic Development Team
