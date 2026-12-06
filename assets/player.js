(() => {
  'use strict';

  const seekStep = 15;
  const selector = '.dumela-blog-audio';
  const svgNamespace = 'http://www.w3.org/2000/svg';
  let shortcutOwner;

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Tab') document.documentElement.setAttribute('data-dba-keyboard', '');
  }, true);
  document.addEventListener('pointerdown', () => {
    document.documentElement.removeAttribute('data-dba-keyboard');
  }, true);

  const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
  const timeLabel = (seconds) => {
    const total = Math.floor(Math.max(0, seconds));
    const minutes = Math.floor(total / 60);
    return `${minutes}:${String(total % 60).padStart(2, '0')}`;
  };
  const spokenTime = (seconds) => {
    const total = Math.round(Math.max(0, seconds));
    const minutes = Math.floor(total / 60);
    const rest = total % 60;
    const secondsLabel = rest === 1 ? '1 segundo' : `${rest} segundos`;
    if (!minutes) return secondsLabel;
    const minutesLabel = minutes === 1 ? '1 minuto' : `${minutes} minutos`;
    return rest ? `${minutesLabel} e ${secondsLabel}` : minutesLabel;
  };

  function makeWaveform(root, wave) {
    let peaks;
    try {
      peaks = JSON.parse(root.dataset.dbaPeaks || '[]');
    } catch {
      return;
    }
    if (!Array.isArray(peaks) || !peaks.length || peaks.length > 1024 ||
        !peaks.every((peak) => typeof peak === 'number' && peak >= 0 && peak <= 1)) {
      return;
    }

    const layer = document.createElementNS(svgNamespace, 'svg');
    layer.setAttribute('viewBox', `0 0 ${peaks.length * 3} 24`);
    layer.setAttribute('preserveAspectRatio', 'none');
    layer.setAttribute('data-dba-wave-bars', '');
    const bars = document.createElementNS(svgNamespace, 'path');
    bars.setAttribute('d', peaks.map((peak, index) => {
      const height = Math.max(1, Math.round(peak * 24));
      return `M${index * 3} 24v-${height}h2v${height}z`;
    }).join(''));
    layer.append(bars);
    const progressLayer = layer.cloneNode(true);
    progressLayer.setAttribute('data-dba-wave-fill', '');
    wave.replaceChildren(layer, progressLayer);
    wave.setAttribute('data-dba-has-peaks', '');
    wave.setAttribute('aria-hidden', 'true');
  }

  function bindSpeedMenu(host, toggle, menu, choose) {
    const options = Array.from(menu.querySelectorAll('[data-dba-rate]'));
    const active = () => menu.contains(document.activeElement);
    let dismissed = false;
    let openedByHover = false;

    function open(focus = true, hover = false) {
      openedByHover = hover;
      menu.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      const trigger = toggle.getBoundingClientRect();
      const below = window.innerHeight - trigger.bottom;
      const above = trigger.top;
      const downward = above < menu.scrollHeight + 14 && below > above;
      host.toggleAttribute('data-dba-menu-below', downward);
      menu.style.maxHeight = `${Math.max(72, (downward ? below : above) - 14)}px`;
      if (focus) (options.find((option) => option.getAttribute('aria-checked') === 'true') || options[0])?.focus({ preventScroll: true });
    }

    function close(restore = false) {
      if (menu.hidden) return;
      const restoreFocus = restore && active();
      menu.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      if (restoreFocus) toggle.focus({ preventScroll: true });
    }

    toggle.addEventListener('click', (event) => {
      if (menu.hidden || openedByHover) open(event.detail === 0);
      else close(true);
    });
    host.addEventListener('pointerenter', (event) => {
      if (event.pointerType === 'mouse' && !dismissed && menu.hidden) open(false, true);
    });
    host.addEventListener('pointerleave', (event) => {
      if (event.pointerType !== 'mouse') return;
      dismissed = false;
      if (!active()) close();
    });
    menu.addEventListener('click', (event) => {
      const option = event.target.closest('[data-dba-rate]');
      if (!option) return;
      dismissed = true;
      choose(Number(option.dataset.dbaRate));
      close(true);
    });
    host.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !menu.hidden) {
        event.preventDefault();
        event.stopPropagation();
        dismissed = true;
        close(true);
      } else if (event.key === 'Tab') {
        close(true);
      } else if (['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        event.stopPropagation();
        if (!active()) { open(true); return; }
        const current = options.indexOf(document.activeElement);
        const delta = event.key === 'ArrowDown' ? 1 : -1;
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? options.length - 1
          : (current + delta + options.length) % options.length;
        options[next]?.focus({ preventScroll: true });
      }
    });
    host.addEventListener('focusout', (event) => {
      if (event.relatedTarget && event.relatedTarget !== document.body && !host.contains(event.relatedTarget)) close();
    });
    document.addEventListener('pointerdown', (event) => {
      if (event.pointerType === 'mouse' && event.target === document.documentElement && event.clientX < 0 && event.clientY < 0) return;
      if (!host.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !host.contains(event.target)) close();
    });
    window.addEventListener('blur', () => close());
    window.addEventListener('resize', () => close(true));
    document.addEventListener('scroll', (event) => {
      if (!menu.contains(event.target)) close(true);
    }, true);
    return options;
  }

  function initialize(root) {
    if (root.hasAttribute('data-dba-ready')) return;
    const find = (name) => root.querySelector(`[data-dba-${name}]`);
    const controls = find('controls');
    const audio = find('audio');
    const play = find('play');
    const label = find('label');
    const back = find('back');
    const forward = find('forward');
    const range = find('progress');
    const elapsed = find('elapsed');
    const durationText = find('duration');
    const speed = find('speed');
    const speedHost = find('speed-wrap');
    const speedMenu = find('speed-menu');
    const wave = find('wave');
    const status = find('status');
    if (!controls || !audio?.dataset.src || !play || !label || !back || !forward ||
        !range || !elapsed || !durationText || !speed || !speedHost || !speedMenu || !wave || !status) return;

    const playLabel = label.textContent.trim() || 'Ouvir o artigo';
    const statedDuration = Number(root.dataset.dbaDuration);
    const hintedDuration = Number.isFinite(statedDuration) && statedDuration > 0 ? statedDuration : 0;
    const track = find('track') || wave.parentElement;
    let pendingPosition = null;
    let wantsPlayback = false;
    let needsReload = false;
    let attempt = 0;
    let desiredSpeed = 1;
    let timelineUsedByPointer = false;
    const rateOptions = bindSpeedMenu(speedHost, speed, speedMenu, setSpeed);

    const duration = () => Number.isFinite(audio.duration) && audio.duration > 0
      ? audio.duration : hintedDuration;
    const position = () => pendingPosition ?? audio.currentTime ?? 0;

    function paintTime() {
      const length = duration();
      const time = length ? clamp(position(), 0, length) : 0;
      const percent = length ? (time / length) * 100 : 0;
      track?.style.setProperty('--dba-progress', `${percent.toFixed(3)}%`);
      range.max = String(length || 1);
      range.value = String(time);
      range.disabled = length === 0;
      if (length) {
        range.setAttribute('aria-valuetext', `${spokenTime(time)} de ${spokenTime(length)}`);
      } else {
        range.removeAttribute('aria-valuetext');
      }
      if (elapsed.textContent !== timeLabel(time)) elapsed.textContent = timeLabel(time);
      const totalLabel = length ? timeLabel(length) : '0:00';
      if (durationText.textContent !== totalLabel) durationText.textContent = totalLabel;
      back.setAttribute('aria-disabled', String(time <= 0));
      forward.setAttribute('aria-disabled', String(!length || time >= length));
    }

    function state(name) {
      root.dataset.dbaState = name;
      const active = name === 'loading' || name === 'playing';
      const text = active ? 'Pausar áudio' : name === 'error' ? 'Tentar reproduzir novamente' : playLabel;
      play.setAttribute('aria-label', text);
      label.textContent = text;
      if (active && name === 'loading') play.setAttribute('aria-busy', 'true');
      else play.removeAttribute('aria-busy');
      const message = name === 'loading' ? 'Carregando áudio.' : name === 'error'
        ? 'Não foi possível carregar o áudio. Tente reproduzir novamente.' : '';
      if (status.textContent !== message) status.textContent = message;
    }

    function seek(seconds) {
      const length = duration();
      if (!length || !Number.isFinite(seconds)) return;
      const target = clamp(seconds, 0, length);
      if (audio.readyState >= 1 && !needsReload) {
        try {
          audio.currentTime = target;
          pendingPosition = null;
        } catch {
          pendingPosition = target;
        }
      } else {
        pendingPosition = target;
      }
      paintTime();
    }

    function setSpeed(value) {
      const rate = clamp(Math.round(value * 10), 10, 20) / 10;
      if (!Number.isFinite(rate)) return;
      desiredSpeed = rate;
      const text = `${String(rate).replace('.', ',')}×`;
      speed.textContent = text;
      speed.setAttribute('aria-label', `Velocidade de reprodução: ${text}`);
      rateOptions.forEach((option) => option.setAttribute('aria-checked', String(Number(option.dataset.dbaRate) === rate)));
      audio.defaultPlaybackRate = rate;
      audio.playbackRate = rate;
    }

    function stop() {
      attempt += 1;
      wantsPlayback = false;
      audio.pause();
      if (root.dataset.dbaState !== 'error') state(audio.ended ? 'ended' : 'paused');
    }

    function fail() {
      pendingPosition ??= audio.currentTime || 0;
      needsReload = true;
      stop();
      state('error');
    }

    function togglePlayback() {
      if (wantsPlayback || !audio.paused) {
        stop();
        return;
      }
      wantsPlayback = true;
      const current = ++attempt;
      state('loading');
      if (!audio.hasAttribute('src')) audio.src = audio.dataset.src;
      else if (needsReload) audio.load();
      needsReload = false;
      if (audio.ended || (duration() && position() >= duration())) seek(0);
      setSpeed(desiredSpeed);

      // Keep play in the user gesture so iOS can approve the initial playback.
      try {
        Promise.resolve(audio.play()).catch(() => {
          if (current === attempt && wantsPlayback) fail();
        });
      } catch {
        if (current === attempt && wantsPlayback) fail();
      }
    }

    play.addEventListener('click', () => {
      shortcutOwner = root;
      togglePlayback();
    });
    back.addEventListener('click', () => {
      if (back.getAttribute('aria-disabled') !== 'true') seek(position() - seekStep);
    });
    forward.addEventListener('click', () => {
      if (forward.getAttribute('aria-disabled') !== 'true') seek(position() + seekStep);
    });
    range.addEventListener('pointerdown', () => { timelineUsedByPointer = true; });
    range.addEventListener('blur', () => { timelineUsedByPointer = false; });
    range.addEventListener('input', () => seek(Number(range.value)));
    document.addEventListener('keydown', (event) => {
      if (shortcutOwner !== root && !root.contains(event.target)) return;
      if (event.defaultPrevented || event.isComposing || event.altKey ||
          event.ctrlKey || event.metaKey || event.shiftKey) return;
      // A pointer seek leaves the range focused. Keep native slider keys for Tab navigation.
      const pointerTimeline = event.target === range && timelineUsedByPointer &&
        !document.documentElement.hasAttribute('data-dba-keyboard');
      if (!pointerTimeline && event.target instanceof Element && event.target.closest(
        'input, select, textarea, [contenteditable], a, [data-dba-speed-wrap], dialog[open]'
      )) return;
      switch (event.key) {
        case ' ':
          if (play.disabled || event.target.closest?.('button, [role="button"]') || event.repeat) return;
          event.preventDefault();
          togglePlayback();
          break;
        case 'ArrowLeft':
        case 'ArrowRight':
          event.preventDefault();
          seek(position() + (event.key === 'ArrowRight' ? seekStep : -seekStep));
          break;
        case 'ArrowUp':
        case 'ArrowDown':
          event.preventDefault();
          setSpeed(desiredSpeed + (event.key === 'ArrowUp' ? 0.1 : -0.1));
          break;
      }
    });

    audio.addEventListener('loadedmetadata', () => {
      setSpeed(desiredSpeed);
      if (pendingPosition !== null) seek(pendingPosition);
      else paintTime();
    });
    ['durationchange', 'timeupdate', 'seeked'].forEach((name) => audio.addEventListener(name, paintTime));
    audio.addEventListener('play', () => {
      if (audio.paused) return;
      wantsPlayback = true;
      state('loading');
    });
    audio.addEventListener('playing', () => {
      if (wantsPlayback) state('playing');
      else audio.pause();
    });
    audio.addEventListener('waiting', () => {
      if (wantsPlayback && !audio.paused) state('loading');
    });
    audio.addEventListener('pause', () => {
      if (!audio.paused || root.dataset.dbaState === 'error') return;
      wantsPlayback = false;
      state(audio.ended ? 'ended' : 'paused');
      paintTime();
    });
    audio.addEventListener('ended', () => {
      wantsPlayback = false;
      state('ended');
      paintTime();
    });
    audio.addEventListener('error', () => {
      // Ignore stale abort events from a load that the listener intentionally stopped.
      if (audio.error?.code !== 1) fail();
    });

    makeWaveform(root, wave);
    if (!root.hasAttribute('tabindex')) root.tabIndex = 0;
    root.setAttribute('aria-keyshortcuts', 'Space ArrowLeft ArrowRight ArrowUp ArrowDown');
    root.setAttribute('data-dba-ready', '');
    controls.hidden = false;
    if (document.readyState !== 'complete') {
      play.disabled = true;
      window.addEventListener('load', () => { play.disabled = false; }, { once: true });
    }
    state('idle');
    paintTime();
  }

  function initializePlayers() {
    document.querySelectorAll(selector).forEach(initialize);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePlayers, { once: true });
  } else {
    initializePlayers();
  }
})();
