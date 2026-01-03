<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>YouStream – Viewer</title>

<script src="../assets/js/app.js"></script>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f9f9f9;
}

/* ===== HEADER ===== */
header {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    background: #fff;
    border-bottom: 1px solid #ddd;
    position: sticky;
    top: 0;
    z-index: 100;
}
header h2 {
    color: #ff0000;
    margin: 0;
}

/* ===== GRID ===== */
.container {
    padding: 20px;
}
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
}

/* ===== CARD ===== */
.card {
    cursor: pointer;
}
.thumb {
    height: 150px;
    background: #000;
    border-radius: 10px;
    position: relative;
}
.thumb::after {
    content: "▶";
    color: white;
    font-size: 40px;
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.title {
    margin-top: 8px;
    font-weight: bold;
}
.desc {
    font-size: 13px;
    color: #666;
}

/* ===== MODAL ===== */
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.85);
    z-index: 999;

    /* layout only — visibility controlled by JS */
    align-items: center;
    justify-content: center;
}

.modal-box {
    background: #fff;
    width: 95%;
    max-width: 900px;
    margin: 40px auto;
    border-radius: 10px;
    padding: 15px;
    position: relative;
}

.close {
    position: absolute;
    right: 12px;
    top: 8px;
    font-size: 22px;
    cursor: pointer;
}

/* ===== VIDEO ===== */
video {
    display: block;
    margin: 0 auto;
    width: 100%;
    aspect-ratio: 16 / 9;
    max-height: 70vh;
    object-fit: contain;
    background: black;
    border-radius: 8px;
}

/* ===== MOBILE ===== */
@media (max-width: 768px) {
    .modal-box {
        margin: 20px auto;
        padding: 10px;
    }
    video {
        max-height: 60vh;
    }
}

/* ===== SMALL MOBILE ===== */
@media (max-width: 480px) {
    video {
        max-height: 55vh;
    }
}
</style>
</head>

<body>

<header>
    <h2>▶ YouStream</h2>
</header>

<div class="container">
    <div id="videos" class="grid"></div>
    <p id="empty" style="display:none;">No videos available</p>
</div>

<!-- ===== MODAL ===== -->
<div id="modal" class="modal">
    <div class="modal-box">
        <span class="close" onclick="closeModal()">✖</span>

        <video id="player" controls>
            <source id="playerSrc" src="" type="video/mp4">
            Your browser does not support HTML5 video.
        </video>

        <h3 id="mTitle"></h3>
        <p id="mDesc"></p>
    </div>
</div>

<script>
const videosDiv = document.getElementById("videos");
const emptyMsg  = document.getElementById("empty");

const modal     = document.getElementById("modal");
const player    = document.getElementById("player");
const playerSrc = document.getElementById("playerSrc");
const mTitle    = document.getElementById("mTitle");
const mDesc     = document.getElementById("mDesc");

/* ===== LOAD VIDEOS ===== */
api("../api/videos.php").then(data => {

    if (!data || data.length === 0) {
        emptyMsg.style.display = "block";
        return;
    }

    data.forEach(v => {
        videosDiv.innerHTML += `
            <div class="card" onclick="openModal(
                '${esc(v.title)}',
                '${v.file_url}',
                '${esc(v.description || "")}'
            )">
                <div class="thumb"></div>
                <div class="title">${esc(v.title)}</div>
                <div class="desc">${esc(v.description || "No description")}</div>
            </div>
        `;
    });
});

/* ===== OPEN MODAL ===== */
function openModal(title, url, desc) {
    mTitle.innerText = title;
    mDesc.innerText  = desc;

    playerSrc.src = url;
    player.load();

    modal.style.display = "flex"; /* enable centering */
}

/* ===== CLOSE ===== */
function closeModal() {
    player.pause();
    playerSrc.src = "";
    modal.style.display = "none";
}

window.onclick = e => {
    if (e.target === modal) closeModal();
};

function esc(text) {
    return text.replace(/[&<>"']/g, m =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])
    );
}
</script>

</body>
</html>
