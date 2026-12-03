
/* =========================================
   1. MENGAMBIL ELEMEN HTML
   ========================================= */

// Mengambil semua kartu tugas dan kolom status dari HTML
const cards = document.querySelectorAll(".task");
const columns = document.querySelectorAll(".task-list");


/* =========================================
   2. PROSES DRAG AND DROP PADA KARTU
   ========================================= */

let draggedCard = null;

// Menambahkan event ketika kartu mulai dan selesai diseret
cards.forEach((card) => {

    card.addEventListener("dragstart", (event) => {
        draggedCard = card;
        card.classList.add("dragging");
        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = "move";
            event.dataTransfer.setData("text/plain", card.dataset.id || "");
        }
    });

    card.addEventListener("dragend", () => {
        draggedCard = null;
        card.classList.remove("dragging");
        columns.forEach((col) => col.classList.remove("drag-over"));
    });

});


/* =========================================
   3. PROSES PEMINDAHAN KARTU KE KOLOM
   ========================================= */

// Mengatur kolom agar bisa menerima kartu yang diseret
columns.forEach((column) => {

    column.addEventListener("dragenter", (event) => {
        event.preventDefault();
        column.classList.add("drag-over");
    });

    column.addEventListener("dragover", (event) => {
        event.preventDefault();
        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = "move";
        }
        column.classList.add("drag-over");
    });

    column.addEventListener("dragleave", (event) => {
        if (!column.contains(event.relatedTarget)) {
            column.classList.remove("drag-over");
        }
    });

    // Menjalankan proses ketika kartu dilepaskan di kolom
    column.addEventListener("drop", (event) => {
        event.preventDefault();
        column.classList.remove("drag-over");

        const transferredId = event.dataTransfer ? event.dataTransfer.getData("text/plain") : "";
        const card = draggedCard
            || document.querySelector(".dragging")
            || (transferredId ? document.querySelector(`.task[data-id="${transferredId}"]`) : null);

        // Menghentikan proses jika tidak ada kartu yang diseret
        if (!card) return;

        // Mengambil ID tugas dan status kolom tujuan
        const id = card.dataset.id;
        const statusBaru = column.dataset.status;

        // Memindahkan kartu ke kolom tujuan pada tampilan
        column.appendChild(card);


        /* =========================================
           4. MENYIMPAN PERUBAHAN KE DATABASE
           ========================================= */

        // Menyiapkan data yang akan dikirim ke PHP
        const data = new FormData();
        data.append("aksi", "pindah");
        data.append("id", id);
        data.append("status", statusBaru);

        // Mengirim data ke index.php menggunakan Fetch API
        fetch("index.php", {
            method: "POST",
            body: data
        }).then(() => {

            if (statusBaru === "done") {
                launchLoveConfetti(event.clientX, event.clientY, column);
                setTimeout(() => window.location.reload(), 1100);
            } else {
                // Memuat ulang halaman setelah proses pengiriman selesai
                window.location.reload();
            }

        });

    });

});


/* =========================================
   5. KONFETI EMOJI LOVE 💜 SAAT DONE
   ========================================= */

function launchLoveConfetti(x, y, targetEl) {
    const rect = targetEl ? targetEl.getBoundingClientRect() : null;
    const originX = x || (rect ? rect.left + rect.width / 2 : window.innerWidth / 2);
    const originY = y || (rect ? rect.top + 80 : window.innerHeight / 2);

    const particles = [];
    const total = 28;

    for (let i = 0; i < total; i++) {
        const el = document.createElement("span");
        el.textContent = "💜";
        const size = 16 + Math.random() * 14;
        el.style.cssText = `
            position: fixed;
            left: 0;
            top: 0;
            font-size: ${size}px;
            pointer-events: none;
            user-select: none;
            z-index: 9999;
            will-change: transform, opacity;
        `;
        document.body.appendChild(el);

        const angle = -Math.PI / 2 + (Math.random() - 0.5) * 1.9;
        const speed = 4 + Math.random() * 7;
        particles.push({
            el,
            x: originX,
            y: originY,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed - 4,
            rot: (Math.random() - 0.5) * 40,
            vrot: (Math.random() - 0.5) * 8,
            life: 1
        });
    }

    function frame() {
        let alive = false;
        for (const p of particles) {
            p.vy += 0.28; 
            p.x += p.vx;
            p.y += p.vy;
            p.rot += p.vrot;
            p.life -= 0.016;

            if (p.life > 0) {
                alive = true;
                p.el.style.transform = `translate(${p.x}px, ${p.y}px) rotate(${p.rot}deg)`;
                p.el.style.opacity = Math.max(0, p.life);
            } else {
                p.el.remove();
            }
        }
        if (alive) requestAnimationFrame(frame);
    }

    requestAnimationFrame(frame);
}
