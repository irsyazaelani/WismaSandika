import React from 'react';
import { AnimatePresence, MotionConfig, motion } from 'motion/react';
import { useApp } from './state/appContext';
import { LoginPage } from './components/LoginPage';
import { SplashScreen } from './components/SplashScreen';
import { WismaSandikaApp } from './components/WismaSandikaApp';

const VIEW_EASE: [number, number, number, number] = [0.22, 1, 0.36, 1];

export const App: React.FC = () => {
  const { state } = useApp();

  return (
    <MotionConfig reducedMotion="user">
      <AnimatePresence mode="wait" initial={false}>
        {!state.isAuthenticated ? (
          <motion.div
            key="login"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.35, ease: VIEW_EASE }}
          >
            <LoginPage />
          </motion.div>
        ) : (
          <motion.div
            key="app"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.35, ease: VIEW_EASE }}
          >
            <WismaSandikaApp />
          </motion.div>
        )}
      </AnimatePresence>

      <AnimatePresence initial={false}>
        {state.showSplash && <SplashScreen key="splash" />}
      </AnimatePresence>

    </MotionConfig>
  );
};

export default App;
