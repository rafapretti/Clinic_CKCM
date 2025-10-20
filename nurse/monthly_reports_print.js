// Dynamic print handler for monthly reports
function handlePrintReport() {
    // Find the active tab
    let activeTabId = null;
    let activeTabName = '';
    
    document.querySelectorAll('.tab-content').forEach(tab => {
        if (tab.style.display === 'block') {
            activeTabId = tab.id;
        }
    });
    
    // Map tab IDs to names
    const tabNames = {
        'tab-meds': 'Medicine Usage',
        'tab-visits': 'Clinic Visits', 
        'tab-incidents': 'Incident Reports',
        'tab-medicine-requests': 'Medicine Requests'
    };
    
    activeTabName = tabNames[activeTabId] || 'Report';
    
    // Create print document dynamically
    const printDoc = document.querySelector('.print-document');
    
    // Build the header
    let printHTML = `
        <div style="display: flex; align-items: center; justify-content: center; gap: 24px; margin-bottom: 12px;">
            <img src="../system_images/ckcm_logo.png" alt="CKCM Logo" style="height: 80px; width: 80px; object-fit: contain;">
            <div style="text-align: center; width: 100%;">
                <div style="font-size: 1.2rem; font-weight: bold; letter-spacing: 1px; color: #222; margin-bottom: 2px;">Republic of the Philippines</div>
                <div style="font-size: 1.3rem; font-weight: bold; letter-spacing: 1px; color: #222;">CHRIST THE KING COLLEGE DE MARANDING INC.</div>
                <div style="font-size: 1rem; font-weight: normal; color: #222;">Maranding, Lala, Lanao del Norte</div>
                <div class="print-title" style="font-size: 2.1rem; font-weight: bold; color: var(--color1); margin-top: 8px;">${activeTabName} Report</div>
                <div class="print-subtitle" style="font-size: 1.1rem; color: #444; margin-top: 2px; margin-bottom: 0.5rem;">
                    <span style="font-size: 1rem; color: #666;">Date Range: See Report</span>
                </div>
            </div>
        </div>
        <hr style="border: 1px solid #bbb; margin-bottom: 18px;">
    `;
    
    // Add the content from the active tab
    if (activeTabId === 'tab-meds') {
        const table = document.querySelector('#tab-meds table').cloneNode(true);
        printHTML += `
            <div class="print-section" style="margin-bottom: 26px;">
                <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Medicine Usage</div>
                ${table.outerHTML}
            </div>
        `;
    } else if (activeTabId === 'tab-visits') {
        const table = document.querySelector('#clinic-visits-table').cloneNode(true);
        // Remove pagination elements
        const pagination = table.querySelector('.pagination');
        if (pagination) pagination.remove();
        printHTML += `
            <div class="print-section" style="margin-bottom: 26px;">
                <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Clinic Visits</div>
                ${table.outerHTML}
            </div>
        `;
    } else if (activeTabId === 'tab-incidents') {
        const table = document.querySelector('#incidents-table').cloneNode(true);
        printHTML += `
            <div class="print-section" style="margin-bottom: 26px;">
                <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Incident Reports</div>
                ${table.outerHTML}
            </div>
        `;
    } else if (activeTabId === 'tab-medicine-requests') {
        const table = document.querySelector('#medicine-requests-table').cloneNode(true);
        printHTML += `
            <div class="print-section" style="margin-bottom: 26px;">
                <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Medicine Requests</div>
                ${table.outerHTML}
            </div>
        `;
    }
    
    // Add footer
    printHTML += `
        <div style="margin-top: 48px; margin-bottom: 18px; display: flex; justify-content: flex-end;">
            <div style="text-align: center;">
                <div style="font-size: 1rem; font-weight: normal;">Prepared and submitted by:</div>
                <div style="height: 18px;"></div>
                <div style="font-size: 1.12rem; font-weight: bold;">Scarlet Marinduque</div>
                <div style="border-top: 1.5px solid #333; width: 240px; margin: 2px auto 2px auto;"></div>
                <div style="font-size: 0.98rem; color: #444;">School Nurse</div>
            </div>
        </div>
    `;
    
    // Set the print document content
    printDoc.innerHTML = printHTML;
    
    // Apply print table styles
    const printTables = printDoc.querySelectorAll('table');
    printTables.forEach(table => {
        table.className = 'print-table';
        table.style.cssText = 'width:100%; border-collapse: collapse; font-size: 0.97rem;';
    });
    
    // Trigger print
    window.print();
}

// Override the existing print button handler
document.addEventListener('DOMContentLoaded', function() {
    // Remove old event listener and add new one
    document.addEventListener('click', function(e) {
        if (e.target && (e.target.id === 'print-report-btn' || e.target.closest('#print-report-btn'))) {
            e.preventDefault();
            e.stopPropagation();
            handlePrintReport();
        }
    }, true); // Use capture phase to override existing handler
});
