<?php
/**
 * CKCM Clinic - Professional Print Format Template
 * Reusable printing format for reports and documents
 * 
 * Usage:
 * 1. Include this file in your page
 * 2. Call printDocument() function with your data
 * 3. Use the CSS classes for styling
 */
?>

<!-- Print CSS Styles -->
<style>
    /* Base Print Styles */
    @media print {
        @page { 
            margin: 0; 
            size: auto;
        }
        
        /* Hide everything except print document */
        body * { 
            visibility: hidden !important; 
        }
        
        .print-document, .print-document * { 
            visibility: visible !important; 
        }
        
        .print-document { 
            display: block !important; 
            position: absolute; 
            left: 0; 
            top: 0; 
            width: 100vw; 
            background: #fff; 
            color: #222; 
            z-index: 9999; 
            box-shadow: none; 
            margin: 0 !important;
            padding: 16px 18px 12px 18px !important;
            box-sizing: border-box;
            min-height: 98vh;
            font-family: Georgia, 'Times New Roman', Times, serif !important;
            font-size: 1rem;
        }
        
        /* Typography */
        .print-title { 
            font-size: 2.1rem !important; 
            color: var(--color1) !important; 
        }
        
        .print-section-title { 
            font-size: 1.08rem !important; 
            color: var(--color1) !important; 
        }
        
        .print-subtitle {
            font-size: 1.1rem;
            color: #444;
        }
        
        /* Tables */
        .print-info-table th, 
        .print-info-table td, 
        .print-table th, 
        .print-table td { 
            border: 1px solid #888 !important; 
            padding: 8px 12px !important; 
            color: #222 !important;
            font-size: 0.97rem !important;
        }
        
        .print-table th,
        .print-info-table th { 
            background: #f7f7f7 !important; 
            color: #222 !important;
            padding-top: 6px !important;
            padding-bottom: 6px !important;
        }
        
        /* Spacing */
        .print-document > div:first-child { 
            margin-bottom: 6px !important; 
        }
        
        hr { 
            margin: 10px 0 14px 0 !important; 
        }
        
        .print-info-table { 
            margin-bottom: 14px !important; 
        }
        
        .print-section { 
            margin-bottom: 14px !important;
            page-break-inside: avoid;
        }
        
        .print-section-title { 
            margin-bottom: 2px !important; 
        }
        
        .print-document .print-section:last-child {
            margin-bottom: 4px !important;
        }
        
        .print-document .print-footer, 
        .print-document .signature-block {
            margin-top: 20px !important;
        }
        
        /* Footer */
        .print-footer { 
            color: #888 !important; 
        }
    }
    
    /* Screen Preview Styles */
    .print-document {
        display: none;
        font-family: Georgia, 'Times New Roman', Times, serif;
        background: white;
        padding: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .print-document.preview {
        display: block;
        border: 1px solid #ddd;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
</style>

<!-- Print Document Template -->
<div class="print-document" id="printDocument" style="display: none;">
    <!-- Header with Logo and School Info -->
    <div style="display: flex; align-items: center; justify-content: center; gap: 24px; margin-bottom: 12px;">
        <img src="../system_images/ckcm_logo.png" alt="CKCM Logo" style="height: 80px; width: 80px; object-fit: contain;">
        <div style="text-align: center; width: 100%;">
            <div style="font-size: 1.2rem; font-weight: bold; letter-spacing: 1px; color: #222; margin-bottom: 2px;">
                Republic of the Philippines
            </div>
            <div style="font-size: 1.3rem; font-weight: bold; letter-spacing: 1px; color: #222;">
                CHRIST THE KING COLLEGE DE MARANDING INC.
            </div>
            <div style="font-size: 1rem; font-weight: normal; color: #222;">
                Maranding, Lala, Lanao del Norte
            </div>
            <div class="print-title" id="printTitle" style="font-size: 2.1rem; font-weight: bold; color: var(--color1); margin-top: 8px;">
                Document Title
            </div>
            <div class="print-subtitle" id="printSubtitle" style="font-size: 1.1rem; color: #444; margin-top: 2px; margin-bottom: 0.5rem;">
                <!-- Subtitle goes here -->
            </div>
        </div>
    </div>
    
    <hr style="border: 1px solid #bbb; margin-bottom: 18px;">
    
    <!-- Summary Section (Optional) -->
    <div id="printSummary" class="print-summary-section" style="display: none;">
        <table class="print-info-table" style="width: 100%; margin-bottom: 26px; border-collapse: collapse;">
            <tr><th colspan="2" style="background: #f0f0f0; padding: 10px; text-align: left;">Report Summary</th></tr>
            <!-- Summary rows will be inserted here -->
        </table>
    </div>
    
    <!-- Main Content Section -->
    <div id="printContent" class="print-section" style="margin-bottom: 26px;">
        <!-- Main content will be inserted here -->
    </div>
    
    <!-- Signature Block -->
    <div class="signature-block" style="margin-top: 48px; margin-bottom: 18px; display: flex; justify-content: flex-end;">
        <div style="text-align: center;">
            <div style="font-size: 1rem; font-weight: normal;">Prepared and submitted by:</div>
            <div style="height: 18px;"></div>
            <div id="printSignatureName" style="font-size: 1.12rem; font-weight: bold;">Scarlet Marinduque</div>
            <div style="border-top: 1.5px solid #333; width: 240px; margin: 2px auto 2px auto;"></div>
            <div id="printSignatureTitle" style="font-size: 0.98rem; color: #444;">School Nurse</div>
        </div>
    </div>
    
    <!-- Footer (Optional) -->
    <div class="print-footer" id="printFooter" style="text-align: center; font-size: 0.85rem; color: #888; margin-top: 20px;">
        <!-- Footer content -->
    </div>
</div>

<!-- Print JavaScript Functions -->
<script>
/**
 * Initialize print document with data
 * @param {Object} config - Configuration object
 * @param {string} config.title - Document title
 * @param {string} config.subtitle - Document subtitle (optional)
 * @param {Object} config.summary - Summary data (optional)
 * @param {string} config.content - Main content HTML
 * @param {Object} config.signature - Signature info (optional)
 * @param {string} config.footer - Footer text (optional)
 */
function initPrintDocument(config) {
    const printDoc = document.getElementById('printDocument');
    
    // Set title
    if (config.title) {
        document.getElementById('printTitle').textContent = config.title;
    }
    
    // Set subtitle
    if (config.subtitle) {
        const subtitleEl = document.getElementById('printSubtitle');
        subtitleEl.innerHTML = config.subtitle;
        subtitleEl.style.display = 'block';
    }
    
    // Set summary
    if (config.summary) {
        const summaryEl = document.getElementById('printSummary');
        const summaryTable = summaryEl.querySelector('.print-info-table');
        
        // Clear existing rows except header
        const rows = summaryTable.querySelectorAll('tr:not(:first-child)');
        rows.forEach(row => row.remove());
        
        // Add summary rows
        Object.entries(config.summary).forEach(([key, value]) => {
            const row = document.createElement('tr');
            row.innerHTML = `<td style="padding: 8px; border: 1px solid #ddd;">${key}</td><td style="padding: 8px; border: 1px solid #ddd;">${value}</td>`;
            summaryTable.appendChild(row);
        });
        
        summaryEl.style.display = 'block';
    }
    
    // Set main content
    if (config.content) {
        document.getElementById('printContent').innerHTML = config.content;
    }
    
    // Set signature
    if (config.signature) {
        if (config.signature.name) {
            document.getElementById('printSignatureName').textContent = config.signature.name;
        }
        if (config.signature.title) {
            document.getElementById('printSignatureTitle').textContent = config.signature.title;
        }
    }
    
    // Set footer
    if (config.footer) {
        const footerEl = document.getElementById('printFooter');
        footerEl.textContent = config.footer;
        footerEl.style.display = 'block';
    }
}

/**
 * Print the document
 */
function printDocument() {
    const printDoc = document.getElementById('printDocument');
    printDoc.style.display = 'block';
    
    // Small delay to ensure content is rendered
    setTimeout(() => {
        window.print();
        
        // Hide print document after printing
        setTimeout(() => {
            printDoc.style.display = 'none';
        }, 100);
    }, 100);
}

/**
 * Preview print document (show on screen)
 */
function previewPrintDocument() {
    const printDoc = document.getElementById('printDocument');
    printDoc.classList.add('preview');
    printDoc.style.display = 'block';
}

/**
 * Hide print preview
 */
function hidePrintPreview() {
    const printDoc = document.getElementById('printDocument');
    printDoc.classList.remove('preview');
    printDoc.style.display = 'none';
}

/**
 * Generate table HTML for print content
 * @param {Array} headers - Table headers
 * @param {Array} rows - Table rows data
 * @param {string} title - Section title (optional)
 * @returns {string} HTML string
 */
function generatePrintTable(headers, rows, title = '') {
    let html = '';
    
    if (title) {
        html += `<div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">${title}</div>`;
    }
    
    html += '<table class="print-table" style="width:100%; border-collapse: collapse; font-size: 0.97rem; margin-bottom: 20px;">';
    
    // Headers
    html += '<thead><tr>';
    headers.forEach(header => {
        html += `<th style="border: 1px solid #888; padding: 8px; background: #f0f0f0; text-align: left;">${header}</th>`;
    });
    html += '</tr></thead>';
    
    // Rows
    html += '<tbody>';
    if (rows.length === 0) {
        html += `<tr><td colspan="${headers.length}" style="border: 1px solid #888; padding: 8px; text-align: center;">No data available</td></tr>`;
    } else {
        rows.forEach(row => {
            html += '<tr>';
            row.forEach(cell => {
                html += `<td style="border: 1px solid #888; padding: 8px;">${cell}</td>`;
            });
            html += '</tr>';
        });
    }
    html += '</tbody></table>';
    
    return html;
}
</script>
