"use client";

import Image from "next/image";
import { useEffect, useRef, useState, type CSSProperties } from "react";
import type { Img } from "@/lib/projects";
import { HeroTitleSvg, HeroTitleText, isDefaultHeroTitle } from "./HeroTitle";

const SLATS = 120; // glass slats across the picture
const HOLD_MS = 4500;
const FLIP_MS = 1000;

const ease = (t: number) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
const clamp = (v: number) => Math.min(1, Math.max(0, v));

/** Aspect ratio of the primary slide (defaults to 16:9). */
const ratio = (s?: Img) => Math.min(3, Math.max(0.5, s?.width && s?.height ? s.width / s.height : 16 / 9));

/** Optimised copy of a slide for the canvas (the originals are 3 to 4 MB). */
const sized = (url: string) => `/_next/image?url=${encodeURIComponent(url)}&w=2048&q=90`;

/**
 * Home hero: a huge thin headline and a full-aspect picture that widens to full screen width as the page scrolls.
 * Slides change on a timer with a WebGL "glass slat" transition.
 * The first slide is plain HTML (fast first paint, crawlers); the canvas fades in over it.
 */
export function HomeHero({ title, slides }: { title: string; slides: Img[] }) {
  const frame = useRef<HTMLDivElement>(null);
  const reveal = useRef<HTMLDivElement>(null);
  const canvas = useRef<HTMLCanvasElement>(null);
  const [ready, setReady] = useState(false);
  const [current, setCurrent] = useState(0);

  // widen the frame to full bleed once the full picture has come into view while scrolling
  useEffect(() => {
    const el = frame.current;
    const rev = reveal.current;
    if (!el || !rev || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let raf = 0;
    const syncScale = () => {
      const rw = rev.clientWidth;
      if (rw > 0) {
        el.style.setProperty("--s", Math.max(0, (el.clientWidth - rw) / rw).toFixed(4));
      }
    };
    const update = () => {
      raf = 0;
      const start = Math.max(0, el.offsetTop + el.offsetHeight - window.innerHeight);
      const p = clamp((window.scrollY - start) / (window.innerHeight * 0.3));
      el.style.setProperty("--p", p.toFixed(3));
    };
    const onScroll = () => {
      if (!raf) raf = requestAnimationFrame(update);
    };
    syncScale();
    update();
    const ro = new ResizeObserver(() => {
      syncScale();
      update();
    });
    ro.observe(el);
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => {
      ro.disconnect();
      window.removeEventListener("scroll", onScroll);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  // slide engine: WebGL, vertical glass slats that refract from one picture into the next
  useEffect(() => {
    const cv = canvas.current;
    const host = reveal.current;
    if (!cv || !host || slides.length === 0) return;
    const gl = cv.getContext("webgl", { alpha: false, antialias: false, premultipliedAlpha: false });
    if (!gl) return; // no WebGL: the first picture stays as plain HTML
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    const vs = "attribute vec2 p;varying vec2 v;void main(){v=p*.5+.5;gl_Position=vec4(p,0.,1.);}";
    const fs = `precision mediump float;varying vec2 v;uniform sampler2D A,B;uniform float t;uniform vec2 sa,sb;
float h(float n){return fract(sin(n*127.1)*43758.5453);}
vec2 cover(vec2 uv,vec2 s){return (uv-.5)*s+.5;}
void main(){
  float N=${SLATS}.;
  float x=v.x*N;float id=floor(x);float f=fract(x);float r=h(id);
  float l=clamp(t*1.55-r*.55,0.,1.);
  float m=l*l*(3.-2.*l);
  float bell=sin(l*3.14159265);
  float dx=((f-.5)*5.+(r-.5)*8.)*bell/N;
  vec2 uv=vec2(clamp(v.x+dx,0.,1.),clamp(v.y+(r-.5)*bell*.03,0.,1.));
  gl_FragColor=mix(texture2D(A,cover(uv,sa)),texture2D(B,cover(uv,sb)),m);
}`;
    const sh = (type: number, src: string) => {
      const o = gl.createShader(type)!;
      gl.shaderSource(o, src);
      gl.compileShader(o);
      return o;
    };
    const prog = gl.createProgram()!;
    gl.attachShader(prog, sh(gl.VERTEX_SHADER, vs));
    gl.attachShader(prog, sh(gl.FRAGMENT_SHADER, fs));
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;
    gl.useProgram(prog);
    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
    const loc = gl.getAttribLocation(prog, "p");
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    gl.uniform1i(gl.getUniformLocation(prog, "A"), 0);
    gl.uniform1i(gl.getUniformLocation(prog, "B"), 1);
    const uT = gl.getUniformLocation(prog, "t");
    const uSa = gl.getUniformLocation(prog, "sa");
    const uSb = gl.getUniformLocation(prog, "sb");

    const images: (HTMLImageElement | null)[] = slides.map(() => null);
    const textures: (WebGLTexture | null)[] = slides.map(() => null);
    const loading: (Promise<void> | null)[] = slides.map(() => null);
    const load = (i: number) => {
      loading[i] ??= new Promise<void>((resolve, reject) => {
        const img = new window.Image();
        img.onload = () => {
          const tex = gl.createTexture();
          gl.bindTexture(gl.TEXTURE_2D, tex);
          gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
          gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, img);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
          images[i] = img;
          textures[i] = tex;
          resolve();
        };
        img.onerror = reject;
        img.src = sized(slides[i].url);
      });
      return loading[i]!;
    };

    let shown = 0;
    let busy = false;
    let visible = true;
    let disposed = false;

    const resize = () => {
      const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      cv.width = Math.round(host.clientWidth * dpr);
      cv.height = Math.round(host.clientHeight * dpr);
      gl.viewport(0, 0, cv.width, cv.height);
    };

    /** "cover" fit: how much of the picture is visible in the canvas */
    const scale = (img: HTMLImageElement): [number, number] => {
      const ca = cv.width / cv.height;
      const ia = img.naturalWidth / img.naturalHeight;
      return ca > ia ? [1, ia / ca] : [ca / ia, 1];
    };

    const draw = (from: number, to: number, t: number) => {
      const a = images[from];
      const b = images[to];
      if (!a || !b) return;
      gl.activeTexture(gl.TEXTURE0);
      gl.bindTexture(gl.TEXTURE_2D, textures[from]);
      gl.activeTexture(gl.TEXTURE1);
      gl.bindTexture(gl.TEXTURE_2D, textures[to]);
      gl.uniform2fv(uSa, scale(a));
      gl.uniform2fv(uSb, scale(b));
      gl.uniform1f(uT, t);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    };

    const flip = (from: number, to: number) =>
      new Promise<void>((resolve) => {
        const start = performance.now();
        const tick = (now: number) => {
          const t = clamp((now - start) / FLIP_MS);
          draw(from, to, ease(t));
          if (t < 1) requestAnimationFrame(tick);
          else resolve();
        };
        requestAnimationFrame(tick);
      });

    const advance = async () => {
      if (busy || disposed || !visible || document.hidden || slides.length < 2) return;
      busy = true;
      const next = (shown + 1) % slides.length;
      try {
        await load(next);
        await flip(shown, next);
        shown = next;
        draw(shown, shown, 0);
        setCurrent(shown);
        load((shown + 1) % slides.length).catch(() => {});
      } catch {
        /* image failed: stay on the current slide */
      }
      busy = false;
    };

    resize();
    load(0)
      .then(() => {
        if (disposed) return;
        draw(0, 0, 0);
        setReady(true);
        if (slides.length > 1) load(1).catch(() => {});
      })
      .catch(() => {});

    const onResize = () => {
      resize();
      draw(shown, shown, 0);
    };
    const ro = new ResizeObserver(onResize);
    ro.observe(host);
    const io = new IntersectionObserver(([e]) => (visible = e.isIntersecting), { threshold: 0.05 });
    io.observe(host);
    const timer = reduced ? 0 : window.setInterval(advance, HOLD_MS);

    return () => {
      disposed = true;
      ro.disconnect();
      io.disconnect();
      if (timer) clearInterval(timer);
      textures.forEach((t) => t && gl.deleteTexture(t));
      gl.deleteProgram(prog);
    };
  }, [slides]);

  const first = slides[0];
  return (
    <section className="hh" aria-label="Featured imagery">
      <h1 className="hh-title">
        {isDefaultHeroTitle(title) ? (
          <>
            <HeroTitleSvg />
            <span className="sr-only-text">{title}</span>
          </>
        ) : (
          <HeroTitleText text={title} />
        )}
      </h1>
      <div className="hh-frame" ref={frame} style={{ "--ar": ratio(first) } as CSSProperties}>
        <div className="hh-reveal" ref={reveal} data-ready={ready}>
          {first && <Image src={first.url} alt={first.alt || title} fill priority sizes="100vw" quality={90} className="hh-first" />}
          <canvas ref={canvas} className="hh-canvas" data-ready={ready} aria-hidden />
        </div>
        <ul className="sr-only-text">
          {slides.map((s, i) => (
            <li key={i}>{s.alt}</li>
          ))}
        </ul>
        <span className="sr-only-text" aria-live="polite">{`Slide ${current + 1} of ${slides.length}`}</span>
      </div>
    </section>
  );
}
