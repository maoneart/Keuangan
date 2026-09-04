<?php
// ai_chat.php
require_once __DIR__ . '/config/database.php';
checkAuth();

$pageTitle = "Chat AI Assistant";
require_once __DIR__ . '/includes/header.php';

$user_id = getUserId();

// Ambil Gemini API Key dari app_settings
$stmt_k = $pdo->query("SELECT key_value FROM app_settings WHERE key_name = 'gemini_api_key' LIMIT 1");
$gemini_key = $stmt_k ? $stmt_k->fetchColumn() : '';
if ($gemini_key === false) $gemini_key = '';
?>

<!-- Page Header for AI Chat -->
<div class="page-light-header" style="background: linear-gradient(135deg, #071228 0%, #0b1b3d 50%, #1e1035 100%); color: #ffffff; border-bottom: 1px solid rgba(255,255,255,0.1);">
  <div class="header-nav-row">
    <a href="index.php" class="back-btn" style="background: rgba(255,255,255,0.15); color: #ffffff; border-color: rgba(255,255,255,0.2);"><i class="bi bi-chevron-left"></i></a>
    <div style="flex: 1; margin-left: 4px;">
      <div style="display: flex; align-items: center; gap: 6px;">
        <h2 class="page-nav-title" style="color: #ffffff; font-size: 1.15rem; margin: 0;">MaoneArt AI Assistant</h2>
        <span class="badge-status" style="background: #8b5cf6; color: #ffffff; font-size: 0.62rem; padding: 1px 6px;">Gemini Pro</span>
      </div>
      <p class="page-nav-sub" style="color: rgba(255,255,255,0.7); margin: 0; font-size: 0.72rem;">Catat transaksi & tanya keuangan otomatis</p>
    </div>
    <a href="profile.php" class="icon-link-btn" style="background: rgba(255,255,255,0.15); color: #ffffff;" title="Atur API Key">
      <i class="bi bi-key-fill"></i>
    </a>
  </div>
</div>

<div class="content-area" style="padding-top: 12px; padding-bottom: 90px; display: flex; flex-direction: column; min-height: 70vh;">

  <!-- Chat Messages Container -->
  <div id="chatMessages" style="display: flex; flex-direction: column; gap: 12px; flex: 1; margin-bottom: 16px;">
    <!-- Initial Greeting Message from AI -->
    <div class="chat-bubble ai" style="display: flex; gap: 10px; align-items: flex-start;">
      <div style="width: 34px; height: 34px; border-radius: 10px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; box-shadow: 0 4px 10px rgba(139, 92, 246, 0.3);">
        <i class="bi bi-robot"></i>
      </div>
      <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 18px 18px 18px 4px; padding: 14px 16px; font-size: 0.84rem; color: var(--text-dark); line-height: 1.5; box-shadow: var(--shadow-subtle); max-width: 86%;">
        <strong>Halo! Saya MaoneArt AI Assistant 🤖✨</strong><br><br>
        Anda bisa curhat atau mencatat segala hal seputar keuangan Anda:<br>
        • 💸 <em>"Makan siang 25rb & bensin 30rb"</em><br>
        • 🤝 <em>"Pinjam uang ke Budi 500rb jatuh tempo tgl 20"</em><br>
        • 🎯 <em>"Bikin target tabungan beli Laptop 10jt"</em><br><br>
        Ketik catatan Anda di bawah ini!
      </div>
    </div>
  </div>

  <!-- Chat Quick Prompts Chips -->
  <div style="display: flex; gap: 6px; overflow-x: auto; padding-bottom: 8px; margin-bottom: 8px; scrollbar-width: none;">
    <button type="button" class="js-quick-prompt tenor-chip" data-prompt="Makan siang 25rb dan beli kopi 18rb">☕ Makan & Kopi</button>
    <button type="button" class="js-quick-prompt tenor-chip" data-prompt="Isi bensin motor 35rb">⛽ Bensin</button>
    <button type="button" class="js-quick-prompt tenor-chip" data-prompt="Gaji bulanan masuk 6.000.000">💰 Terima Gaji</button>
    <button type="button" class="js-quick-prompt tenor-chip" data-prompt="Pinjam uang ke Budi 1jt jatuh tempo tgl 15">🤝 Catat Hutang</button>
  </div>

  <!-- Chat Input Bar -->
  <div style="position: sticky; bottom: 76px; background: #ffffff; border: 1px solid var(--border-light); border-radius: 20px; padding: 6px 8px 6px 14px; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.06);">
    <input type="text" id="chatInput" placeholder="Ketik transaksi / tanya keuangan..." style="flex: 1; border: none; outline: none; font-size: 0.88rem; background: transparent; font-family: var(--font-main);" autocomplete="off">
    <button type="button" id="btnSendChat" style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: #ffffff; border: none; display: flex; align-items: center; justify-content: center; font-size: 1rem; cursor: pointer; box-shadow: 0 4px 10px rgba(139, 92, 246, 0.3);">
      <i class="bi bi-send-fill"></i>
    </button>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const chatMessages = document.getElementById('chatMessages');
  const chatInput = document.getElementById('chatInput');
  const btnSend = document.getElementById('btnSendChat');
  const apiKey = <?= json_encode($gemini_key) ?>;

  function appendUserMessage(text) {
    const bubble = document.createElement('div');
    bubble.style.cssText = 'display: flex; justify-content: flex-end; margin-bottom: 6px;';
    bubble.innerHTML = `
      <div style="background: linear-gradient(135deg, #0047cc 0%, #0056fb 100%); color: #ffffff; border-radius: 18px 18px 4px 18px; padding: 12px 16px; font-size: 0.85rem; line-height: 1.4; max-width: 82%; box-shadow: 0 4px 12px rgba(0, 71, 204, 0.2);">
        ${text}
      </div>
    `;
    chatMessages.appendChild(bubble);
    bubble.scrollIntoView({ behavior: 'smooth' });
  }

  function formatMarkdown(md) {
    if (!md) return '';
    let html = md;
    
    // Escape standard tags first to avoid injection
    html = html.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    
    // Headers (### Header)
    html = html.replace(/^### (.*$)/gim, '<h4 style="font-size: 0.95rem; font-weight: 800; color: #1e293b; margin: 12px 0 6px 0;">$1</h4>');
    html = html.replace(/^## (.*$)/gim, '<h3 style="font-size: 1.05rem; font-weight: 800; color: #0047cc; margin: 14px 0 8px 0;">$1</h3>');
    html = html.replace(/^# (.*$)/gim, '<h2 style="font-size: 1.15rem; font-weight: 800; color: #0047cc; margin: 16px 0 8px 0;">$1</h2>');
    
    // Bold (**text** or __text__)
    html = html.replace(/\*\*(.*?)\*\*/g, '<strong style="color: #0f172a; font-weight: 700;">$1</strong>');
    html = html.replace(/__(.*?)__/g, '<strong>$1</strong>');
    
    // Italic (*text* or _text_)
    html = html.replace(/\*(.*?)\*/g, '<em>$1</em>');
    html = html.replace(/_(.*?)_/g, '<em>$1</em>');
    
    // Blockquote (> quote)
    html = html.replace(/^&gt; (.*$)/gim, '<blockquote style="border-left: 3px solid #0056fb; background: #f0f4ff; margin: 8px 0; padding: 6px 12px; border-radius: 4px; font-weight: 700; color: #0037a3;">$1</blockquote>');
    
    // Horizontal rule (---)
    html = html.replace(/^---$/gim, '<hr style="border: none; border-top: 1px solid #e2e8f0; margin: 10px 0;">');
    
    // Bullet points (* or -)
    html = html.replace(/^\s*[\*\-]\s+(.*$)/gim, '<div style="display: flex; gap: 6px; margin: 4px 0 4px 6px;"><span>•</span><div>$1</div></div>');
    
    // Numbered lists (1. item)
    html = html.replace(/^\s*(\d+)\.\s+(.*$)/gim, '<div style="display: flex; gap: 6px; margin: 4px 0 4px 6px;"><span style="font-weight: 700;">$1.</span><div>$2</div></div>');
    
    // Newlines to br (outside custom blocks)
    html = html.replace(/\n\n/g, '<div style="height: 8px;"></div>');
    html = html.replace(/\n/g, '<br>');
    
    return html;
  }

  function formatRupiah(num) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(num || 0);
  }

  function extractJsonAndText(fullText) {
    let cleanText = fullText;
    let transactions = [];

    // Cari blok json ```json { ... } ```
    const jsonMatch = fullText.match(/```(?:json)?\s*([\s\S]*?)\s*```/);
    if (jsonMatch) {
      try {
        const parsed = JSON.parse(jsonMatch[1]);
        if (parsed.transactions && Array.isArray(parsed.transactions)) {
          transactions = parsed.transactions;
        } else if (Array.isArray(parsed)) {
          transactions = parsed;
        }
        cleanText = fullText.replace(/```(?:json)?\s*[\s\S]*?\s*```/, '').trim();
      } catch (e) {
        // Coba regex manual jika json sedikit cacat
      }
    } else {
      // Coba match raw { "transactions": [ ... ] }
      const rawMatch = fullText.match(/\{\s*"transactions"\s*:\s*\[[\s\S]*?\]\s*\}/);
      if (rawMatch) {
        try {
          const parsed = JSON.parse(rawMatch[0]);
          if (parsed.transactions && Array.isArray(parsed.transactions)) {
            transactions = parsed.transactions;
          }
          cleanText = fullText.replace(rawMatch[0], '').trim();
        } catch (_) {}
      }
    }

    return { cleanText, transactions };
  }

  function appendAiMessage(fullRawReply, isError = false) {
    const bubble = document.createElement('div');
    bubble.style.cssText = 'display: flex; gap: 10px; align-items: flex-start; margin-bottom: 8px;';
    
    if (isError) {
      bubble.innerHTML = `
        <div style="width: 34px; height: 34px; border-radius: 10px; background: #ef4444; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
          <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 18px 18px 18px 4px; padding: 14px 16px; font-size: 0.84rem; color: var(--text-dark); line-height: 1.5; box-shadow: var(--shadow-subtle); max-width: 88%;">
          ${fullRawReply}
        </div>
      `;
      chatMessages.appendChild(bubble);
      bubble.scrollIntoView({ behavior: 'smooth' });
      return;
    }

    const { cleanText, transactions } = extractJsonAndText(fullRawReply);
    const formattedContent = formatMarkdown(cleanText);
    const cardId = 'ai-action-' + Date.now();

    let actionCardHtml = '';
    if (transactions && transactions.length > 0) {
      let txItemsHtml = '';
      transactions.forEach(tx => {
        const type = (tx.type || 'pengeluaran').toLowerCase();
        let badgeColor = '#ef4444';
        let badgeBg = '#fee2e2';
        let badgeLabel = 'Pengeluaran';
        let iconClass = 'bi-arrow-up-right';
        let prefix = '-';

        if (type === 'pemasukan') {
          badgeColor = '#10b981';
          badgeBg = '#d1fae5';
          badgeLabel = 'Pemasukan';
          iconClass = 'bi-arrow-down-left';
          prefix = '+';
        } else if (type === 'hutang' || type === 'piutang') {
          badgeColor = '#d97706';
          badgeBg = '#fef3c7';
          badgeLabel = (type === 'hutang') ? 'Hutang/Cicilan' : 'Piutang';
          iconClass = 'bi-credit-card-2-front';
          prefix = '';
        } else if (type.includes('tabungan')) {
          badgeColor = '#8b5cf6';
          badgeBg = '#ede9fe';
          badgeLabel = (type === 'target_tabungan') ? 'Target Impian' : 'Setoran Tabungan';
          iconClass = 'bi-piggy-bank';
          prefix = (type === 'target_tabungan') ? 'Target ' : '+';
        }

        const title = tx.note || tx.categoryName || tx.personName || tx.targetName || 'Catatan Keuangan';
        const dateStr = tx.date || new Date().toISOString().split('T')[0];

        txItemsHtml += `
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 10px; margin-bottom: 6px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
            <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0;">
              <div style="width: 28px; height: 28px; border-radius: 8px; background: ${badgeBg}; color: ${badgeColor}; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0;">
                <i class="bi ${iconClass}"></i>
              </div>
              <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                  <span style="font-size: 0.62rem; font-weight: 700; background: ${badgeBg}; color: ${badgeColor}; padding: 1px 5px; border-radius: 4px; text-transform: uppercase;">${badgeLabel}</span>
                  <span style="font-size: 0.65rem; color: #64748b;"><i class="bi bi-calendar3"></i> ${dateStr}</span>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${title}</div>
              </div>
            </div>
            <div style="font-size: 0.85rem; font-weight: 800; color: ${badgeColor}; white-space: nowrap;">
              ${prefix}${formatRupiah(tx.amount || tx.targetAmount || 0)}
            </div>
          </div>
        `;
      });

      actionCardHtml = `
        <div id="${cardId}" style="margin-top: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
          <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
            <div style="display: flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; color: #d97706; text-transform: uppercase; letter-spacing: 0.5px;">
              <i class="bi bi-lightning-charge-fill"></i> ${transactions.length} CATATAN TERDETEKSI
            </div>
          </div>
          <div style="margin-bottom: 10px;">
            ${txItemsHtml}
          </div>
          <button type="button" class="btn-save-ai-tx w-full" style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; border: none; border-radius: 10px; padding: 10px 14px; font-size: 0.84rem; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); transition: all 0.2s;">
            <i class="bi bi-cloud-arrow-up-fill"></i> Simpan ke Database Keuangan
          </button>
        </div>
      `;
    }

    bubble.innerHTML = `
      <div style="width: 34px; height: 34px; border-radius: 10px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; box-shadow: 0 4px 10px rgba(139, 92, 246, 0.25);">
        <i class="bi bi-robot"></i>
      </div>
      <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 18px 18px 18px 4px; padding: 14px 16px; font-size: 0.84rem; color: var(--text-dark); line-height: 1.5; box-shadow: var(--shadow-subtle); max-width: 88%;">
        ${formattedContent}
        ${actionCardHtml}
      </div>
    `;
    chatMessages.appendChild(bubble);
    bubble.scrollIntoView({ behavior: 'smooth' });

    // Pasang event listener tombol simpan
    if (transactions && transactions.length > 0) {
      const cardEl = document.getElementById(cardId);
      if (cardEl) {
        const btnSave = cardEl.querySelector('.btn-save-ai-tx');
        if (btnSave) {
          btnSave.addEventListener('click', async () => {
            btnSave.disabled = true;
            btnSave.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan data...';
            
            try {
              const res = await fetch('api/ai_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transactions: transactions })
              });
              const resData = await res.json();
              if (resData.status === 'success') {
                btnSave.style.background = '#059669';
                btnSave.innerHTML = 'Semua Catatan Telah Disimpan ✅';
                showAlertModal({
                  title: 'Berhasil Disimpan!',
                  message: `${resData.message}<br><br>Data telah tercatat langsung di database MySQL phpMyAdmin (db_keuangan).`,
                  confirmText: 'Selesai'
                });
              } else {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="bi bi-cloud-arrow-up-fill"></i> Coba Simpan Lagi';
                showAlertModal({
                  title: 'Gagal Menyimpan',
                  message: resData.message || 'Terjadi kesalahan saat menyimpan catatan.',
                  confirmText: 'Tutup'
                });
              }
            } catch (err) {
              btnSave.disabled = false;
              btnSave.innerHTML = '<i class="bi bi-cloud-arrow-up-fill"></i> Coba Simpan Lagi';
              showAlertModal({
                title: 'Error Koneksi',
                message: 'Gagal terhubung ke API penyimpanan: ' + err,
                confirmText: 'Tutup'
              });
            }
          });
        }
      }
    }
  }

  async function callGeminiApi(modelName, text, apiKey) {
    const todayStr = new Date().toISOString().split('T')[0];
    const systemPrompt = `Anda adalah MaoneArt Financial AI Assistant. Analisis input keuangan pengguna secara cerdas, ramah, dan solutif dalam bahasa Indonesia. Hari ini adalah tanggal: ${todayStr}.\n\nInput Pengguna: "${text}"\n\nTugas Anda:\n1. Berikan analisis ramah: kelompokkan Pemasukan, Cicilan/Hutang, Tagihan Rutin/Kebutuhan, dan Tabungan/Investasi beserta hitungan total dan sisa saldo bersih.\n2. Di AKHIR respons Anda, WAJIB sertakan blok JSON valid terbungkus kode \`\`\`json { "transactions": [...] } \`\`\` yang merinci semua transaksi yang terdeteksi dengan format:\n{\n  "transactions": [\n    {\n      "type": "pemasukan" | "pengeluaran" | "hutang" | "piutang" | "target_tabungan" | "setoran_tabungan",\n      "amount": 5400000,\n      "categoryName": "Gaji & Upah" (atau nama kategori sesuai konteks),\n      "personName": "Nama pemberi/peminjam (jika hutang/piutang)",\n      "targetName": "Nama target (jika tabungan)",\n      "date": "YYYY-MM-DD",\n      "note": "Catatan singkat"\n    }\n  ]\n}`;

    const response = await fetch(`https://generativelanguage.googleapis.com/v1beta/models/${modelName}:generateContent?key=${apiKey}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        contents: [{
          parts: [{ text: systemPrompt }]
        }]
      })
    });
    return await response.json();
  }

  async function handleSendMessage(userText) {
    const text = userText || chatInput.value.trim();
    if (!text) return;

    appendUserMessage(text);
    chatInput.value = '';

    if (!apiKey) {
      setTimeout(() => {
        appendAiMessage('⚠️ **Gemini API Key belum diatur!**<br>Silakan buka menu <a href="profile.php" style="color: var(--blue-primary); font-weight: 700;">Pengaturan</a> untuk memasukkan Google Gemini API Key Anda.', true);
      }, 300);
      return;
    }

    const loadingId = 'loading-' + Date.now();
    const loadingDiv = document.createElement('div');
    loadingDiv.id = loadingId;
    loadingDiv.style.cssText = 'display: flex; gap: 10px; align-items: flex-start; margin-bottom: 6px;';
    loadingDiv.innerHTML = `
      <div style="width: 34px; height: 34px; border-radius: 10px; background: #8b5cf6; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; animation: pulse 1.5s infinite;">
        <i class="bi bi-robot"></i>
      </div>
      <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 18px 18px 18px 4px; padding: 12px 16px; font-size: 0.82rem; color: var(--text-muted); display: flex; align-items: center; gap: 8px;">
        <i class="bi bi-hourglass-split"></i> AI sedang menganalisis & menyusun catatan keuangan Anda...
      </div>
    `;
    chatMessages.appendChild(loadingDiv);
    loadingDiv.scrollIntoView({ behavior: 'smooth' });

    const modelsToTry = ['gemini-3.6-flash', 'gemini-flash-latest', 'gemini-2.5-flash-lite'];
    let successReply = null;
    let lastError = null;

    for (const model of modelsToTry) {
      try {
        const data = await callGeminiApi(model, text, apiKey);
        if (data.candidates && data.candidates[0] && data.candidates[0].content && data.candidates[0].content.parts) {
          successReply = data.candidates[0].content.parts[0].text;
          break;
        } else if (data.error) {
          lastError = data.error.message || JSON.stringify(data.error);
        }
      } catch (err) {
        lastError = err.message || String(err);
      }
    }

    const elLoading = document.getElementById(loadingId);
    if (elLoading) elLoading.remove();

    if (successReply) {
      appendAiMessage(successReply);
    } else {
      appendAiMessage(`⚠️ **Gagal memproses catatan:** ${lastError || 'Terjadi gangguan koneksi ke server Gemini AI.'}`, true);
    }
  }

  btnSend.addEventListener('click', () => handleSendMessage());
  chatInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') handleSendMessage();
  });

  document.querySelectorAll('.js-quick-prompt').forEach(btn => {
    btn.addEventListener('click', () => {
      handleSendMessage(btn.dataset.prompt);
    });
  });
});
</script>

<?php 
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/footer.php'; 
?>
