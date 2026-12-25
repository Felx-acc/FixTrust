function confirmAction(message) {
    return confirm(message);
}

// Tambah baris item sparepart pada form Invoice Technician
function addSparepartRow() {
    const container = document.getElementById('sparepart-container');
    if (!container) return;

    const row = document.createElement('div');
    row.className = 'sparepart-row';
    row.style.cssText = 'display: grid; grid-template-columns: 2fr 2fr 1fr 1.5fr auto; gap: 0.5rem; margin-bottom: 0.6rem; align-items: center;';
    
    row.innerHTML = `
        <input type="text" name="part_name[]" class="form-control" placeholder="Nama Komponen/Sparepart" required>
        <input type="text" name="part_desc[]" class="form-control" placeholder="Keterangan (opsional)">
        <input type="number" name="part_qty[]" class="form-control part-qty" placeholder="Qty" min="1" value="1" oninput="calculateInvoiceTotal()" required>
        <input type="number" name="part_price[]" class="form-control part-price" placeholder="Harga Satuan" min="0" value="0" oninput="calculateInvoiceTotal()" required>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeSparepartRow(this)">X</button>
    `;
    container.appendChild(row);
}

function removeSparepartRow(btn) {
    btn.parentElement.remove();
    calculateInvoiceTotal();
}

function calculateInvoiceTotal() {
    const serviceFee = parseFloat(document.getElementById('service_fee')?.value) || 0;
    const qtys = document.querySelectorAll('.part-qty');
    const prices = document.querySelectorAll('.part-price');
    
    let partsTotal = 0;
    for (let i = 0; i < qtys.length; i++) {
        const q = parseFloat(qtys[i].value) || 0;
        const p = parseFloat(prices[i].value) || 0;
        partsTotal += (q * p);
    }
    
    const grandTotal = serviceFee + partsTotal;
    const displayEl = document.getElementById('grand-total-display');
    if (displayEl) {
        displayEl.innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }
}