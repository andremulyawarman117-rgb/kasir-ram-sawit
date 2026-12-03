#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Hand Tracking Filter - Flying Love & High-FPS Async
===================================================
Filter kamera real-time yang bereaksi terhadap gerakan tangan.

Install (disarankan Python 3.10 - 3.12):
    pip install opencv-python mediapipe numpy

Jalankan:
    python hand_filter.py

Kontrol:
    1-4 / SPASI : ganti filter (Thunderstorm, Flying Love, Disco, Cyberpunk)
    M           : mirror ON/OFF
    F           : layar penuh
    C           : ganti kamera
    K / Q / ESC : keluar

Gesture:
    - Tunjukkan tangan  -> efek mengikuti jari & telapak tangan
    - Dua tangan        -> petir / energi di antara kedua tangan (Thunderstorm)
    - Cubit (jempol+telunjuk) -> ledakan hati / sambaran petir / kembang api
"""

import math
import os
import random
import threading
import time
from collections import deque

import cv2
import numpy as np

# --------------------------------------------------------------------------
# Konfigurasi
# --------------------------------------------------------------------------
WINDOW = "Hand Tracking Filter - Flying Love & High-FPS Async"
CAM_W, CAM_H, CAM_FPS = 1280, 720, 60
DETECT_W = 480          # lebar frame yang dikirim ke MediaPipe (kecil = cepat)
MAX_HEARTS = 160
FONT = cv2.FONT_HERSHEY_SIMPLEX

FILTERS = [
    "EXTREME THUNDERSTORM",
    "FLYING LOVE",
    "DISCO PARTY",
    "CYBERPUNK LASER CLUB",
]
FILTER_COLORS = [(255, 210, 120), (255, 160, 255), (80, 255, 255), (0, 255, 255)]

TIPS = (4, 8, 12, 16, 20)
HAND_CONNECTIONS = [
    (0, 1), (1, 2), (2, 3), (3, 4), (0, 5), (5, 6), (6, 7), (7, 8),
    (5, 9), (9, 10), (10, 11), (11, 12), (9, 13), (13, 14), (14, 15),
    (15, 16), (13, 17), (0, 17), (17, 18), (18, 19), (19, 20),
]


# --------------------------------------------------------------------------
# Kamera & hand tracker (dua-duanya berjalan di thread sendiri = async)
# --------------------------------------------------------------------------
class CameraStream:
    def __init__(self, index=0):
        self._pending = None
        self._frame = None
        self._seq = 0
        self._lock = threading.Lock()
        self._running = True
        self._cap = self._open(index)
        self._thread = threading.Thread(target=self._loop, daemon=True)
        self._thread.start()

    @staticmethod
    def _open(index):
        backend = cv2.CAP_DSHOW if os.name == "nt" else cv2.CAP_ANY
        cap = cv2.VideoCapture(index, backend)
        try:
            cap.set(cv2.CAP_PROP_FOURCC, cv2.VideoWriter_fourcc(*"MJPG"))
        except Exception:
            pass
        cap.set(cv2.CAP_PROP_FRAME_WIDTH, CAM_W)
        cap.set(cv2.CAP_PROP_FRAME_HEIGHT, CAM_H)
        cap.set(cv2.CAP_PROP_FPS, CAM_FPS)
        cap.set(cv2.CAP_PROP_BUFFERSIZE, 1)
        return cap

    def _loop(self):
        while self._running:
            if self._pending is not None:
                new = self._open(self._pending)
                if new.isOpened():
                    self._cap.release()
                    self._cap = new
                else:
                    new.release()
                self._pending = None
            if not self._cap.isOpened():
                time.sleep(0.05)
                continue
            ok, frame = self._cap.read()
            if ok:
                with self._lock:
                    self._frame = frame
                    self._seq += 1
            else:
                time.sleep(0.01)

    def read(self):
        with self._lock:
            if self._frame is None:
                return None, -1
            return self._frame.copy(), self._seq

    def switch(self, index):
        self._pending = index

    def stop(self):
        self._running = False
        self._thread.join(timeout=1.0)
        self._cap.release()


class HandTracker:
    def __init__(self):
        import mediapipe as mp
        if not hasattr(mp, "solutions"):
            raise RuntimeError(
                "Versi mediapipe kamu tidak punya mp.solutions. "
                "Coba: pip install mediapipe==0.10.14"
            )
        self._hands = mp.solutions.hands.Hands(
            static_image_mode=False,
            max_num_hands=2,
            model_complexity=0,
            min_detection_confidence=0.6,
            min_tracking_confidence=0.5,
        )
        self._lock = threading.Lock()
        self._event = threading.Event()
        self._input = None
        self._result = []
        self._running = True
        self._thread = threading.Thread(target=self._loop, daemon=True)
        self._thread.start()

    def submit(self, frame_bgr):
        with self._lock:
            self._input = frame_bgr
        self._event.set()

    def get(self):
        with self._lock:
            return list(self._result)

    def _loop(self):
        while self._running:
            self._event.wait(0.1)
            self._event.clear()
            with self._lock:
                frame, self._input = self._input, None
            if frame is None:
                continue
            res = self._hands.process(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
            hands = []
            if res.multi_hand_landmarks:
                for lm in res.multi_hand_landmarks:
                    hands.append(np.array([[p.x, p.y] for p in lm.landmark],
                                          dtype=np.float32))
            with self._lock:
                self._result = hands

    def stop(self):
        self._running = False
        self._event.set()
        self._thread.join(timeout=1.0)
        self._hands.close()


# --------------------------------------------------------------------------
# Helper umum
# --------------------------------------------------------------------------
def ip(p):
    return int(p[0]), int(p[1])


def hsv_color(h, s=1.0, v=1.0):
    c = cv2.cvtColor(np.uint8([[[int(h) % 180, int(s * 255), int(v * 255)]]]),
                     cv2.COLOR_HSV2BGR)[0, 0]
    return int(c[0]), int(c[1]), int(c[2])


def scale_color(c, k):
    return tuple(int(min(255, v * k)) for v in c)


def palm_center(p):
    return p[[0, 5, 9, 13, 17]].mean(axis=0)


def hand_size(p):
    return float(np.linalg.norm(p[0] - p[9])) + 1e-6


def is_pinch(p):
    return float(np.linalg.norm(p[4] - p[8])) < 0.35 * hand_size(p)


def put_text(frame, text, org, scale, color, thick=2):
    cv2.putText(frame, text, org, FONT, scale, (0, 0, 0), thick + 3, cv2.LINE_AA)
    cv2.putText(frame, text, org, FONT, scale, color, thick, cv2.LINE_AA)


def paste_sprite(frame, sprite, cx, cy, alpha=1.0):
    """Tempel sprite BGRA ke frame dengan alpha blending (aman di tepi layar)."""
    H, W = frame.shape[:2]
    sh, sw = sprite.shape[:2]
    x0, y0 = int(cx - sw / 2), int(cy - sh / 2)
    fx0, fy0 = max(x0, 0), max(y0, 0)
    fx1, fy1 = min(x0 + sw, W), min(y0 + sh, H)
    if fx0 >= fx1 or fy0 >= fy1:
        return
    sp = sprite[fy0 - y0:fy1 - y0, fx0 - x0:fx1 - x0]
    a = sp[:, :, 3:4].astype(np.float32) * (alpha / 255.0)
    roi = frame[fy0:fy1, fx0:fx1]
    roi[:] = (sp[:, :, :3] * a + roi * (1.0 - a)).astype(np.uint8)


def make_heart_sprite(color, size=128):
    t = np.linspace(0, 2 * np.pi, 240)
    x = 16 * np.sin(t) ** 3
    y = -(13 * np.cos(t) - 5 * np.cos(2 * t) - 2 * np.cos(3 * t) - np.cos(4 * t))
    k = size * 0.021
    pts = np.stack([x * k + size / 2, y * k + size / 2 - size * 0.03], axis=1)
    pts_i = (pts * 16).astype(np.int32)

    mask = np.zeros((size, size), np.uint8)
    cv2.fillPoly(mask, [pts_i], 255, cv2.LINE_AA, shift=4)
    glow = cv2.GaussianBlur(mask, (0, 0), size * 0.05)
    alpha = np.maximum(mask, (glow * 0.55).astype(np.uint8))

    yy, xx = np.mgrid[0:size, 0:size].astype(np.float32)
    d = np.hypot(xx - 0.38 * size, yy - 0.35 * size) / size
    light = np.clip(1.2 - d * 1.4, 0, 1)[..., None]
    base = np.array(color, np.float32)[None, None, :]
    bgr = base * (0.75 + 0.45 * light) + 255 * 0.35 * light ** 3
    bgr = np.clip(bgr, 0, 255).astype(np.uint8)
    cv2.polylines(bgr, [pts_i], True, (255, 235, 255), 2, cv2.LINE_AA, shift=4)
    return np.dstack([bgr, alpha])


HEART_COLORS = [(190, 90, 255), (160, 60, 255), (225, 150, 255), (200, 120, 255)]
HEART_BASE = [make_heart_sprite(c) for c in HEART_COLORS]


def make_bolt(p0, p1, jitter=40.0, depth=5):
    """Petir zig-zag dengan midpoint displacement."""
    pts = [np.array(p0, float), np.array(p1, float)]
    for _ in range(depth):
        new = []
        for a, b in zip(pts[:-1], pts[1:]):
            mid = (a + b) / 2
            d = b - a
            n = np.array([-d[1], d[0]])
            n /= (np.linalg.norm(n) + 1e-6)
            mid = mid + n * random.uniform(-1, 1) * jitter
            new += [a, mid]
        new.append(pts[-1])
        pts = new
        jitter *= 0.55
    return np.array(pts)


class Glow:
    """Layer bercahaya (digambar di resolusi setengah, di-blur, lalu ditambahkan)."""

    def __init__(self, w, h, k=0.5):
        self.k = k
        self.buf = np.zeros((max(1, int(h * k)), max(1, int(w * k)), 3), np.uint8)

    def _p(self, p):
        return int(p[0] * self.k), int(p[1] * self.k)

    def line(self, a, b, color, thick=4):
        cv2.line(self.buf, self._p(a), self._p(b), color,
                 max(1, int(thick * self.k)), cv2.LINE_AA)

    def polyline(self, pts, color, thick=4):
        arr = (np.asarray(pts) * self.k).astype(np.int32)
        cv2.polylines(self.buf, [arr], False, color,
                      max(1, int(thick * self.k)), cv2.LINE_AA)

    def circle(self, c, r, color, fill=True, thick=3):
        cv2.circle(self.buf, self._p(c), max(1, int(r * self.k)), color,
                   -1 if fill else max(1, int(thick * self.k)), cv2.LINE_AA)

    def poly(self, pts, color):
        cv2.fillPoly(self.buf, [(np.asarray(pts) * self.k).astype(np.int32)], color)

    def apply(self, frame, sigma=5, gain=1.0):
        b = cv2.GaussianBlur(self.buf, (0, 0), sigma)
        if gain != 1.0:
            b = cv2.convertScaleAbs(b, alpha=gain)
        up = cv2.resize(b, (frame.shape[1], frame.shape[0]),
                        interpolation=cv2.INTER_LINEAR)
        return cv2.add(frame, up)


def draw_skeleton(frame, hands, color, s):
    th = max(1, int(3 * s))
    for p in hands:
        for a, b in HAND_CONNECTIONS:
            cv2.line(frame, ip(p[a]), ip(p[b]), color, th, cv2.LINE_AA)
            cv2.line(frame, ip(p[a]), ip(p[b]), (255, 255, 255), 1, cv2.LINE_AA)
        for i in TIPS:
            cv2.circle(frame, ip(p[i]), int(5 * s) + 1, (255, 255, 255), -1, cv2.LINE_AA)


def draw_disco_ball(frame, cx, cy, r, t):
    cv2.line(frame, (cx, 0), (cx, cy - r), (200, 200, 200), 1, cv2.LINE_AA)
    cv2.circle(frame, (cx, cy), r, (55, 55, 55), -1, cv2.LINE_AA)
    for i, lat_deg in enumerate(range(-66, 67, 22)):
        lat = math.radians(lat_deg)
        for j in range(12):
            ang = j * math.radians(30) + t * 0.8
            z = math.cos(ang)
            if z <= 0:
                continue
            px = cx + r * math.cos(lat) * math.sin(ang)
            py = cy + r * math.sin(lat)
            sz = max(1, int(r * 0.17 * z))
            col = hsv_color(j * 15 + t * 60 + i * 20, 0.35, 0.55 + 0.45 * z)
            cv2.rectangle(frame, (int(px) - sz, int(py) - sz),
                          (int(px) + sz, int(py) + sz), col, -1)
    cv2.circle(frame, (cx, cy), r, (230, 230, 230), 1, cv2.LINE_AA)


class Heart:
    __slots__ = ("x", "y", "vx", "vy", "size", "life", "max_life", "ci", "phase")

    def __init__(self, x, y, vx, vy, size, life, ci):
        self.x, self.y, self.vx, self.vy = x, y, vx, vy
        self.size, self.life, self.max_life, self.ci = size, life, life, ci
        self.phase = random.uniform(0, 6.28)


# --------------------------------------------------------------------------
# Efek
# --------------------------------------------------------------------------
class Effects:
    def __init__(self):
        self.t = 0.0
        self.hearts = []
        self.sprites = {}
        self.drops = None
        self.drops_wh = None
        self.bolts = []          # [pts, ttl, thick]
        self.flash = 0.0
        self.trails = {}
        self.sparks = []         # [x, y, vx, vy, life, hue]
        self.pinch_state = {}

    # ----- utilitas ------------------------------------------------------
    def sprite(self, ci, size):
        size = int(max(12, min(110, size)) // 6 * 6)
        key = (ci, size)
        sp = self.sprites.get(key)
        if sp is None:
            sp = cv2.resize(HEART_BASE[ci], (size, size), interpolation=cv2.INTER_AREA)
            self.sprites[key] = sp
        return sp

    def pinch_events(self, hands):
        events = []
        for hi, p in enumerate(hands):
            pin = is_pinch(p)
            if pin and not self.pinch_state.get(hi, False):
                events.append((p[4] + p[8]) / 2)
            self.pinch_state[hi] = pin
        for k in list(self.pinch_state):
            if k >= len(hands):
                del self.pinch_state[k]
        return events

    def spawn_heart(self, x, y, s, burst=False):
        if len(self.hearts) >= MAX_HEARTS:
            return
        if burst:
            ang = random.uniform(0, 2 * math.pi)
            sp = random.uniform(150, 420) * s
            vx, vy = math.cos(ang) * sp, math.sin(ang) * sp
        else:
            vx, vy = random.uniform(-30, 30) * s, random.uniform(-160, -60) * s
        self.hearts.append(Heart(x, y, vx, vy, random.uniform(20, 56) * s,
                                 random.uniform(1.4, 2.8), random.randrange(4)))

    def spawn_spark(self, x, y, s, hue):
        ang = random.uniform(0, 2 * math.pi)
        sp = random.uniform(30, 160) * s
        self.sparks.append([x, y, math.cos(ang) * sp, math.sin(ang) * sp,
                            random.uniform(0.3, 0.8), hue])

    def draw_sparks(self, frame, dt, s):
        alive = []
        for sp in self.sparks:
            sp[4] -= dt
            if sp[4] <= 0:
                continue
            sp[0] += sp[2] * dt
            sp[1] += sp[3] * dt
            col = hsv_color(sp[5], 0.5, 1.0)
            cv2.circle(frame, ip(sp[:2]), max(1, int(3 * s * sp[4] * 2)), col, -1, cv2.LINE_AA)
            alive.append(sp)
        self.sparks = alive[-300:]

    # ----- dispatcher ----------------------------------------------------
    def render(self, idx, frame, hands, dt):
        self.t += dt
        s = frame.shape[1] / 1280.0
        fn = (self.thunder, self.love, self.disco, self.cyber)[idx]
        return fn(frame, hands, dt, s)

    # ----- 1. THUNDERSTORM ----------------------------------------------
    def thunder(self, frame, hands, dt, s):
        h, w = frame.shape[:2]
        frame = cv2.multiply(frame, (1.25, 1.0, 0.75, 0))
        frame = cv2.convertScaleAbs(frame, alpha=0.8)

        # hujan
        if self.drops is None or self.drops_wh != (w, h):
            n = 170
            self.drops_wh = (w, h)
            self.drops = np.stack([
                np.random.rand(n) * w * 1.2, np.random.rand(n) * h,
                (15 + np.random.rand(n) * 25) * s,
                (800 + np.random.rand(n) * 500) * s], axis=1)
        d = self.drops
        d[:, 1] += d[:, 3] * dt
        d[:, 0] -= 0.18 * d[:, 3] * dt
        gone = d[:, 1] > h
        if gone.any():
            d[gone, 1] = -d[gone, 2]
            d[gone, 0] = np.random.rand(int(gone.sum())) * w * 1.2
        d[:, 0] %= (w * 1.2)
        for x, y, l, _ in d:
            cv2.line(frame, (int(x), int(y)), (int(x + 0.18 * l), int(y - l)),
                     (235, 215, 190), 1, cv2.LINE_AA)

        # sumber petir
        for pt in self.pinch_events(hands):
            self._sky_bolt(pt[0], pt[1], w, s)
        if random.random() < 0.45 * dt:
            self._sky_bolt(random.uniform(0.1, 0.9) * w, random.uniform(0.4, 0.8) * h, w, s)

        live = []
        if len(hands) >= 2:
            a, b = hands[0], hands[1]
            for k in TIPS:
                if random.random() < 0.8:
                    dist = float(np.linalg.norm(a[k] - b[k]))
                    live.append([make_bolt(a[k], b[k], max(8 * s, 0.14 * dist), 5), 0, 3 * s])
            pa, pb = palm_center(a), palm_center(b)
            dist = float(np.linalg.norm(pa - pb))
            live.append([make_bolt(pa, pb, max(10 * s, 0.15 * dist), 5), 0, 5 * s])
        for p in hands:
            for k in TIPS:
                if random.random() < 3.0 * dt:
                    ang = random.uniform(-math.pi * 0.9, -math.pi * 0.1)
                    L = random.uniform(80, 220) * s
                    end = p[k] + L * np.array([math.cos(ang), math.sin(ang)])
                    self.bolts.append([make_bolt(p[k], end, 0.2 * L, 4), 0.07, 3 * s])

        glow = Glow(w, h)
        crisp = []
        for b in self.bolts:
            b[1] -= dt
            if random.random() < 0.88:
                glow.polyline(b[0], (255, 170, 50), b[2] * 2.2)
                crisp.append(b)
        self.bolts = [b for b in self.bolts if b[1] > 0]
        for b in live:
            glow.polyline(b[0], (255, 170, 50), b[2] * 2.2)
            crisp.append(b)

        if len(hands) >= 2:
            pa, pb = palm_center(hands[0]), palm_center(hands[1])
            mid = (pa + pb) / 2
            dist = float(np.linalg.norm(pa - pb))
            r = max(12 * s, min(0.22 * dist, 70 * s)) * random.uniform(0.8, 1.2)
            glow.circle(mid, r * 1.6, (255, 160, 40))
            cv2.circle(frame, ip(mid), max(2, int(r * 0.35)), (255, 255, 255), -1, cv2.LINE_AA)

        frame = glow.apply(frame, sigma=4, gain=1.8)
        for b in crisp:
            cv2.polylines(frame, [b[0].astype(np.int32)], False, (255, 255, 255),
                          max(1, int(b[2] * 0.6)), cv2.LINE_AA)

        if self.flash > 0:
            frame = cv2.convertScaleAbs(frame, alpha=1.0, beta=self.flash * 90 * random.uniform(0.6, 1.0))
            self.flash = max(0.0, self.flash - dt * 4)

        draw_skeleton(frame, hands, (255, 200, 100), s)
        return frame

    def _sky_bolt(self, x, y_end, w, s):
        start = (x + random.uniform(-80, 80) * s, 0)
        pts = make_bolt(start, (x, y_end), 70 * s, 6)
        self.bolts.append([pts, 0.22, 5 * s])
        i = len(pts) // 2
        end = pts[i] + np.array([random.uniform(-250, 250) * s, random.uniform(80, 250) * s])
        self.bolts.append([make_bolt(pts[i], end, 40 * s, 5), 0.18, 3 * s])
        self.flash = 1.0

    # ----- 2. FLYING LOVE -----------------------------------------------
    def love(self, frame, hands, dt, s):
        h, w = frame.shape[:2]
        pink = np.full_like(frame, (205, 140, 255))
        frame = cv2.addWeighted(frame, 0.72, pink, 0.28, 0)

        for p in hands:
            for k in TIPS:
                if random.random() < 5.0 * dt:
                    self.spawn_heart(p[k][0], p[k][1], s)
            pc = palm_center(p)
            if random.random() < 8.0 * dt:
                self.spawn_heart(pc[0], pc[1], s)
        for pt in self.pinch_events(hands):
            for _ in range(30):
                self.spawn_heart(pt[0], pt[1], s, burst=True)
        if random.random() < 6.0 * dt:
            self.spawn_heart(random.uniform(0, w), h + 20 * s, s)

        alive = []
        for hd in self.hearts:
            hd.life -= dt
            if hd.life <= 0:
                continue
            k = min(1.0, 1.2 * dt)
            hd.vx += (0 - hd.vx) * k
            hd.vy += (-90 * s - hd.vy) * k
            hd.x += (hd.vx + math.sin(hd.phase + self.t * 3) * 25 * s) * dt
            hd.y += hd.vy * dt
            a = min(1.0, hd.life / 0.6) * min(1.0, (hd.max_life - hd.life) / 0.15 + 0.2)
            paste_sprite(frame, self.sprite(hd.ci, hd.size), hd.x, hd.y, a)
            alive.append(hd)
        self.hearts = alive

        for p in hands:  # lingkaran hati mengorbit telapak tangan
            pc, hs = palm_center(p), hand_size(p)
            for k in range(6):
                ang = self.t * 2 + k * 2 * math.pi / 6
                pos = pc + hs * 1.1 * np.array([math.cos(ang), math.sin(ang)])
                paste_sprite(frame, self.sprite(k % 4, max(18 * s, hs * 0.35)), pos[0], pos[1], 0.9)

        draw_skeleton(frame, hands, (255, 120, 255), s)
        return frame

    # ----- 3. DISCO ------------------------------------------------------
    def disco(self, frame, hands, dt, s):
        h, w = frame.shape[:2]
        t = self.t
        beat = max(0.0, math.cos(2 * math.pi * t * 2.1)) ** 6
        hue = (t * 30) % 180
        tint = np.full_like(frame, hsv_color(hue, 0.9, 1.0))
        frame = cv2.addWeighted(frame, 0.78, tint, 0.22, 0)
        frame = cv2.convertScaleAbs(frame, alpha=1.0, beta=beat * 25)

        glow = Glow(w, h)
        cx, cy = w // 2, int(70 * s)
        for i in range(7):
            ang = math.radians(90 + 62 * math.sin(t * 0.9 + i * 0.95))
            sp = math.radians(5)
            col = scale_color(hsv_color((hue + i * 26) % 180, 1, 1), 0.55)
            L = h * 1.6
            p1 = (cx + L * math.cos(ang - sp), cy + L * math.sin(ang - sp))
            p2 = (cx + L * math.cos(ang + sp), cy + L * math.sin(ang + sp))
            glow.poly([(cx, cy), p1, p2], col)

        active = set()
        for hi, p in enumerate(hands):
            for f in TIPS:
                key = (hi, f)
                active.add(key)
                dq = self.trails.setdefault(key, deque(maxlen=14))
                dq.append((float(p[f][0]), float(p[f][1])))
                n = len(dq)
                for k in range(1, n):
                    col = hsv_color(f * 30 + t * 80 + k * 4, 1, 1)
                    th = 1 + 7 * s * k / n
                    glow.line(dq[k - 1], dq[k], col, th * 2)
                    cv2.line(frame, ip(dq[k - 1]), ip(dq[k]), col, max(1, int(th)), cv2.LINE_AA)
                rc = hsv_color(f * 30 + t * 80, 1, 1)
                rad = (14 + 10 * beat) * s
                glow.circle(p[f], rad, rc, fill=False, thick=4)
                cv2.circle(frame, ip(p[f]), int(rad), rc, 2, cv2.LINE_AA)
            if random.random() < 20 * dt:
                q = p[random.choice(TIPS)]
                self.spawn_spark(q[0], q[1], s, random.randrange(180))
        for key in list(self.trails):
            if key not in active:
                del self.trails[key]

        for pt in self.pinch_events(hands):
            for _ in range(40):
                self.spawn_spark(pt[0], pt[1], s * 2.5, random.randrange(180))

        frame = glow.apply(frame, sigma=9, gain=0.8)
        self.draw_sparks(frame, dt, s)
        draw_disco_ball(frame, cx, cy, int(46 * s), t)
        draw_skeleton(frame, hands, (255, 255, 255), s)
        return frame

    # ----- 4. CYBERPUNK LASER CLUB --------------------------------------
    def cyber(self, frame, hands, dt, s):
        h, w = frame.shape[:2]
        t = self.t
        beat = max(0.0, math.cos(2 * math.pi * t * 2.2)) ** 6

        frame = cv2.multiply(frame, (1.15, 0.7, 1.1, 0))
        frame = cv2.convertScaleAbs(frame, alpha=0.9, beta=beat * 15)
        sh = max(2, int(5 * s))
        frame[:, :, 2] = np.roll(frame[:, :, 2], sh, axis=1)
        frame[:, :, 0] = np.roll(frame[:, :, 0], -sh, axis=1)

        glow = Glow(w, h)
        mag, cyan, yel = (255, 0, 255), (255, 255, 0), (0, 230, 255)

        # grid lantai neon
        hor = int(h * 0.68)
        for i in range(-14, 15):
            glow.line((w / 2, hor), (w / 2 + i * w * 0.12, h), scale_color(mag, 0.6), 2)
        for k in range(8):
            f = ((k + (t * 0.6) % 1) / 8)
            y = hor + (h - hor) * f ** 2
            glow.line((0, y), (w, y), scale_color(cyan, 0.5), 2)

        # laser sapuan dari dua sudut atas
        palette = [cyan, mag, yel]
        L = w * 1.4
        for side in (0, 1):
            for i in range(3):
                a = math.radians(35 + i * 20 + 12 * math.sin(t * 1.7 + i + side * 2))
                dx = math.cos(a) if side == 0 else -math.cos(a)
                src = (0, 0) if side == 0 else (w, 0)
                end = (src[0] + dx * L, src[1] + math.sin(a) * L)
                glow.line(src, end, palette[(i + side) % 3], 5 * s)

        # laser ke ujung jari + orb
        for p in hands:
            for f in TIPS:
                tip = p[f]
                src = (0, 0) if tip[0] < w / 2 else (w, 0)
                end = (tip[0] + (tip[0] - src[0]) * 0.3, tip[1] + (tip[1] - src[1]) * 0.3)
                col = palette[f % 3]
                glow.line(src, end, col, 6 * s)
                glow.circle(tip, 18 * s, yel)
                cv2.circle(frame, ip(tip), int(7 * s) + 1, (255, 255, 255), -1, cv2.LINE_AA)

        for pt in self.pinch_events(hands):
            for _ in range(10):
                ang = random.uniform(0, 2 * math.pi)
                glow.line(pt, (pt[0] + math.cos(ang) * 300 * s, pt[1] + math.sin(ang) * 300 * s),
                          random.choice(palette), 6 * s)

        frame = glow.apply(frame, sigma=5, gain=1.4)

        # equalizer
        n = 32
        bw = w / n
        for i in range(n):
            v = 0.5 + 0.5 * math.sin(t * (2.2 + 0.31 * i) + i * 0.9)
            v *= (0.55 + 0.45 * beat)
            hh = int(v * 0.22 * h)
            cv2.rectangle(frame, (int(i * bw) + 2, h - hh), (int((i + 1) * bw) - 2, h),
                          hsv_color(i * 180 / n + t * 20, 1, 1), -1)

        # scanline + glitch
        frame[::3] = cv2.convertScaleAbs(frame[::3], alpha=0.78)
        if random.random() < 2.5 * dt:
            y0 = random.randint(0, max(1, h - 40))
            hh = random.randint(8, 40)
            frame[y0:y0 + hh] = np.roll(frame[y0:y0 + hh], int(random.uniform(-40, 40) * s), axis=1)

        draw_disco_ball(frame, w // 2, int(50 * s), int(28 * s), t)
        draw_skeleton(frame, hands, (255, 255, 0), s)
        return frame


# --------------------------------------------------------------------------
# UI
# --------------------------------------------------------------------------
def draw_ui(frame, filt, fps, mirror):
    h, w = frame.shape[:2]
    s = w / 1280.0
    put_text(frame, f"FILTER: {FILTERS[filt]}", (int(14 * s) + 4, int(38 * s) + 8),
             max(0.55, 0.9 * s), FILTER_COLORS[filt], 2)

    text = (f"FPS: {int(fps)} (Async) | [1-4] Filter | [M] Mirror: {'ON' if mirror else 'OFF'}"
            f" | [F] Layar Penuh | [C] Kamera | [K] Keluar")
    fs = max(0.45, 0.55 * s)
    (tw, th), _ = cv2.getTextSize(text, FONT, fs, 1)
    if tw > w - 20:
        fs *= (w - 20) / tw
        (tw, th), _ = cv2.getTextSize(text, FONT, fs, 1)
    bar = th + 16
    frame[h - bar:] = (frame[h - bar:] * 0.45).astype(np.uint8)
    cv2.putText(frame, text, (10, h - 8), FONT, fs, (255, 255, 255), 1, cv2.LINE_AA)


# --------------------------------------------------------------------------
# Main
# --------------------------------------------------------------------------
def main():
    cam = CameraStream(0)
    tracker = HandTracker()
    fx = Effects()

    cv2.namedWindow(WINDOW, cv2.WINDOW_NORMAL)
    cv2.resizeWindow(WINDOW, 1100, 620)

    mirror, fullscreen, filt, cam_idx = True, False, 0, 0
    fps, prev, last_seq, shown = 30.0, time.time(), -1, False

    try:
        while True:
            frame, seq = cam.read()
            if frame is not None and seq != last_seq:
                last_seq = seq
                if mirror:
                    frame = cv2.flip(frame, 1)
                h, w = frame.shape[:2]
                small = cv2.resize(frame, (DETECT_W, int(DETECT_W * h / w)))
                tracker.submit(small)
                hands = [p * np.array([w, h], np.float32) for p in tracker.get()]

                now = time.time()
                dt = min(now - prev, 0.1)
                prev = now
                fps = fps * 0.9 + (1.0 / max(dt, 1e-3)) * 0.1

                frame = fx.render(filt, frame, hands, dt)
                draw_ui(frame, filt, fps, mirror)
                cv2.imshow(WINDOW, frame)
                shown = True
            else:
                time.sleep(0.002)

            key = cv2.waitKey(1) & 0xFF
            if 65 <= key <= 90:
                key += 32
            if key in (ord("k"), ord("q"), 27):
                break
            elif key == ord("m"):
                mirror = not mirror
            elif key == ord("f"):
                fullscreen = not fullscreen
                cv2.setWindowProperty(
                    WINDOW, cv2.WND_PROP_FULLSCREEN,
                    cv2.WINDOW_FULLSCREEN if fullscreen else cv2.WINDOW_NORMAL)
            elif key == ord("c"):
                cam_idx = (cam_idx + 1) % 4
                cam.switch(cam_idx)
            elif key == 32:
                filt = (filt + 1) % len(FILTERS)
            elif ord("1") <= key <= ord("4"):
                filt = key - ord("1")

            if shown and cv2.getWindowProperty(WINDOW, cv2.WND_PROP_VISIBLE) < 1:
                break
    finally:
        cam.stop()
        tracker.stop()
        cv2.destroyAllWindows()


if __name__ == "__main__":
    main()