(() => {
  'use strict';
  const endpoint = 'nn-news-action.php';

  async function send(payload) {
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await response.json().catch(() => ({ok: false, message: 'Unexpected response.'}));
    if (!response.ok || !data.ok) throw new Error(data.message || 'Request failed.');
    return data;
  }

  document.querySelectorAll('.nn-news-like-button').forEach(button => {
    button.addEventListener('click', async () => {
      button.disabled = true;
      try {
        const data = await send({action: 'like', post_id: Number(button.dataset.postId), csrf: button.dataset.csrf});
        button.classList.toggle('liked', data.liked);
        button.querySelector('span').textContent = data.liked ? 'Liked' : 'Like';
        button.querySelector('strong').textContent = data.count;
      } catch (error) {
        window.alert(error.message);
      } finally {
        button.disabled = false;
      }
    });
  });

  document.querySelectorAll('.nn-news-share-button').forEach(button => {
    button.addEventListener('click', async () => {
      const share = {title: button.dataset.shareTitle, url: button.dataset.shareUrl};
      if (navigator.share) {
        try { await navigator.share(share); } catch (_) {}
      } else {
        await navigator.clipboard.writeText(share.url);
        const original = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check2"></i> Link copied';
        window.setTimeout(() => { button.innerHTML = original; }, 1800);
      }
    });
  });

  document.querySelectorAll('.nn-news-comment-form').forEach(form => {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const status = form.querySelector('.nn-news-form-status');
      const button = form.querySelector('button[type="submit"]');
      const values = Object.fromEntries(new FormData(form).entries());
      status.textContent = 'Submitting…';
      button.disabled = true;
      try {
        const data = await send({...values, action: 'comment'});
        status.textContent = data.message;
        form.reset();
      } catch (error) {
        status.textContent = error.message;
      } finally {
        button.disabled = false;
      }
    });
  });

  document.querySelectorAll('.nn-news-subscribe-form').forEach(form => {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const status = form.parentElement.querySelector('.nn-news-form-status');
      const button = form.querySelector('button');
      const values = Object.fromEntries(new FormData(form).entries());
      status.textContent = 'Subscribing…';
      button.disabled = true;
      try {
        const data = await send({...values, action: 'subscribe'});
        status.textContent = data.message;
        form.reset();
      } catch (error) {
        status.textContent = error.message;
      } finally {
        button.disabled = false;
      }
    });
  });

  // Replace the character-limited premium quote with complete article sentences.
  const summaryQuote = document.querySelector('.nn-news-summary-quote');
  const articleParagraphs = document.querySelectorAll('.nn-news-article-content p');
  if (summaryQuote && articleParagraphs.length) {
    const sourceParagraph = Array.from(articleParagraphs)
      .map(paragraph => paragraph.textContent.replace(/\s+/g, ' ').trim())
      .find(text => text.length >= 80);

    if (sourceParagraph) {
      const completeSentences = sourceParagraph.match(/[^.!?।]+[.!?।]+/g);
      const replacement = completeSentences && completeSentences.length
        ? completeSentences.slice(0, 2).join(' ').trim()
        : sourceParagraph;

      summaryQuote.textContent = `“${replacement}”`;
    }
  }
})();
