// Wait for QZ Tray library to load from CDN
function waitForQZ(timeout = 10000) {
  return new Promise((resolve, reject) => {
    const startTime = Date.now();

    const checkQZ = () => {
      if (window.qz && window.qz.websocket) {
        resolve(window.qz);
      } else if (Date.now() - startTime > timeout) {
        reject(new Error('QZ Tray library failed to load. Please ensure the QZ Tray desktop application is installed and running.'));
      } else {
        setTimeout(checkQZ, 100);
      }
    };

    checkQZ();
  });
}

const QZ_TRAY_CONFIG = {
  isConnected: false,
  connectionAttempts: 0,
  maxAttempts: 3,
  qzReady: false,
};

// Initialize QZ Tray library reference
waitForQZ().then(() => {
  QZ_TRAY_CONFIG.qzReady = true;
  console.log('QZ Tray library loaded successfully');
}).catch(error => {
  console.warn('QZ Tray library not available:', error.message);
});

async function connectQZ() {
  if (!QZ_TRAY_CONFIG.qzReady) {
    try {
      await waitForQZ();
      QZ_TRAY_CONFIG.qzReady = true;
    } catch (error) {
      throw new Error('QZ Tray not available: ' + error.message);
    }
  }

  if (QZ_TRAY_CONFIG.isConnected) {
    return true;
  }

  try {
    const qz = window.qz;

    if (!qz.websocket.isActive()) {
      await qz.websocket.connect();
    }
    QZ_TRAY_CONFIG.isConnected = true;
    QZ_TRAY_CONFIG.connectionAttempts = 0;
    return true;
  } catch (error) {
    QZ_TRAY_CONFIG.connectionAttempts++;

    if (QZ_TRAY_CONFIG.connectionAttempts >= QZ_TRAY_CONFIG.maxAttempts) {
      console.error('Failed to connect to QZ Tray after multiple attempts:', error);
      throw new Error('Unable to connect to QZ Tray. Make sure the QZ Tray application is running.');
    }

    throw error;
  }
}

async function getPrinters() {
  try {
    await connectQZ();
    const qz = window.qz;
    const printers = await qz.printers.find();
    return printers;
  } catch (error) {
    console.error('Failed to get printers:', error);
    throw error;
  }
}

async function getDefaultPrinter() {
  try {
    const qz = window.qz;
    if (!qz || !qz.printers) {
      return null;
    }
    const defaultPrinter = await qz.printers.getDefault();
    return defaultPrinter;
  } catch (error) {
    console.error('Failed to get default printer:', error);
    return null;
  }
}

async function printHTML(htmlContent, options = {}) {
  const {
    printerName = null,
    copies = 1,
    landscape = false,
    margins = { top: 0, right: 0, bottom: 0, left: 0 },
  } = options;

  try {
    await connectQZ();
    const qz = window.qz;

    let printer = printerName;
    if (!printer) {
      printer = await getDefaultPrinter();
      if (!printer) {
        const printers = await getPrinters();
        if (printers.length === 0) {
          throw new Error('No printers available');
        }
        printer = printers[0];
      }
    }

    const config = qz.configs.create(printer);
    config.set('copies', copies);
    config.set('orientation', landscape ? 'landscape' : 'portrait');
    config.set('margins.top', margins.top);
    config.set('margins.right', margins.right);
    config.set('margins.bottom', margins.bottom);
    config.set('margins.left', margins.left);

    await qz.print(config, [{ type: 'html', format: 'plain', data: htmlContent }]);
    return { success: true, printer };
  } catch (error) {
    console.error('Print error:', error);
    throw error;
  }
}

async function printIFrame(frameId, printerName = null, copies = 1) {
  try {
    const frame = document.getElementById(frameId);
    if (!frame) {
      throw new Error(`Frame with id '${frameId}' not found`);
    }

    const htmlContent = frame.contentDocument?.documentElement.outerHTML;
    if (!htmlContent) {
      throw new Error('Unable to get content from frame');
    }

    return await printHTML(htmlContent, { printerName, copies });
  } catch (error) {
    console.error('Print iframe error:', error);
    throw error;
  }
}

async function printURL(url, options = {}) {
  const {
    printerName = null,
    copies = 1,
  } = options;

  try {
    await connectQZ();
    const qz = window.qz;

    let printer = printerName;
    if (!printer) {
      printer = await getDefaultPrinter();
      if (!printer) {
        const printers = await getPrinters();
        if (printers.length === 0) {
          throw new Error('No printers available');
        }
        printer = printers[0];
      }
    }

    const config = qz.configs.create(printer);
    config.set('copies', copies);

    await qz.print(config, [{ type: 'url', format: 'html', data: url }]);
    return { success: true, printer };
  } catch (error) {
    console.error('Print URL error:', error);
    throw error;
  }
}

async function disconnect() {
  try {
    const qz = window.qz;
    if (qz && qz.websocket && qz.websocket.isActive()) {
      await qz.websocket.disconnect();
      QZ_TRAY_CONFIG.isConnected = false;
    }
  } catch (error) {
    console.error('Disconnect error:', error);
  }
}

window.QZTray = {
  connectQZ,
  getPrinters,
  getDefaultPrinter,
  printHTML,
  printIFrame,
  printURL,
  disconnect,
};

export { connectQZ, getPrinters, getDefaultPrinter, printHTML, printIFrame, printURL, disconnect };
