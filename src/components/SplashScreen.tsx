import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'motion/react';
import { useApp } from '../state/appContext';

const LOAD_DURATION_MS = 2000;
const AUTO_CONTINUE_MS = 2350;
const EASE_OUT: [number, number, number, number] = [0.22, 1, 0.36, 1];

export const SplashScreen: React.FC = () => {
  const { dismissSplash } = useApp();
  const reducedMotion = useReducedMotion();
  const [progress, setProgress] = useState(0);

  useEffect(() => {
    if (reducedMotion) {
      setProgress(100);
      const quickTimer = window.setTimeout(() => {
        dismissSplash();
      }, 1000);
      return () => window.clearTimeout(quickTimer);
    }

    let rafId = 0;
    const start = performance.now();

    const tick = (now: number) => {
      const elapsed = Math.min(1, (now - start) / LOAD_DURATION_MS);
      const eased = 1 - Math.pow(1 - elapsed, 3);
      setProgress(Math.round(eased * 100));
      if (elapsed < 1) {
        rafId = window.requestAnimationFrame(tick);
      }
    };

    rafId = window.requestAnimationFrame(tick);
    const doneTimer = window.setTimeout(() => {
      dismissSplash();
    }, AUTO_CONTINUE_MS);

    return () => {
      window.cancelAnimationFrame(rafId);
      window.clearTimeout(doneTimer);
    };
  }, [dismissSplash, reducedMotion]);

  return (
    <motion.div
      className="wisma-splash-stage"
      onClick={dismissSplash}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') dismissSplash();
      }}
      aria-label="Wisma Sandika"
      initial={reducedMotion ? false : { opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={
        reducedMotion
          ? { opacity: 0, transition: { duration: 0.15 } }
          : { opacity: 0, pointerEvents: 'none', transition: { duration: 0.58, ease: [0.32, 0, 0.2, 1] } }
      }
      transition={{ duration: 0.35, ease: EASE_OUT }}
    >
      <div className="wisma-splash-canvas">
        <motion.div
          className="wisma-splash-center"
          exit={
            reducedMotion
              ? { opacity: 0 }
              : { opacity: 0, y: -16, transition: { duration: 0.4, ease: EASE_OUT } }
          }
        >
          <h1 className="wisma-splash-title">
            <span className="wisma-splash-mask">
              <motion.span
                className="inline-block"
                initial={reducedMotion ? false : { y: '110%', opacity: 0 }}
                animate={{ y: '0%', opacity: 1 }}
                transition={{ duration: 0.65, ease: EASE_OUT }}
              >
                Wisma
              </motion.span>
            </span>{' '}
            <span className="wisma-splash-mask">
              <motion.span
                className="inline-block font-semibold text-[#cdeedb]"
                initial={reducedMotion ? false : { y: '110%', opacity: 0 }}
                animate={{ y: '0%', opacity: 1 }}
                transition={{ duration: 0.65, delay: 0.1, ease: EASE_OUT }}
              >
                Sandika
              </motion.span>
            </span>
          </h1>

          <motion.div
            className="wisma-splash-line-track"
            role="progressbar"
            aria-valuenow={progress}
            aria-valuemin={0}
            aria-valuemax={100}
            initial={reducedMotion ? false : { opacity: 0, scaleX: 0.6 }}
            animate={{ opacity: 1, scaleX: 1 }}
            transition={{ duration: 0.45, delay: 0.22, ease: EASE_OUT }}
          >
            <div
              className="wisma-splash-line-fill"
              style={{ transform: `scaleX(${progress / 100})` }}
            />
          </motion.div>
        </motion.div>

        <motion.button
          type="button"
          className="wisma-splash-continue"
          initial={reducedMotion ? false : { opacity: 0 }}
          animate={{ opacity: 0.65 }}
          exit={{ opacity: 0, transition: { duration: 0.2 } }}
          whileHover={{ opacity: 1 }}
          transition={{ duration: 0.4, delay: 0.45 }}
          onClick={(e) => {
            e.stopPropagation();
            dismissSplash();
          }}
        >
          Masuk ke Portal →
        </motion.button>
      </div>
    </motion.div>
  );
};
