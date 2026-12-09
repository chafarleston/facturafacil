// Constantes de la facturación electrónica de Costa Rica (Hacienda v4.4).

export const VERSION = '4.4';

export const NS = {
  factura: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/facturaElectronica',
  tiquete: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/tiqueteElectronico',
  notaCredito: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/notaCreditoElectronica',
  notaDebito: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/notaDebitoElectronica',
  facturaCompra: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/facturaElectronicaCompra',
  facturaExportacion: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/facturaElectronicaExportacion',
  reciboPago: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/reciboElectronicoPago',
  mensajeReceptor: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/v4.4/mensajeReceptor',
};

export const ROOT = {
  factura: 'FacturaElectronica',
  tiquete: 'TiqueteElectronico',
  notaCredito: 'NotaCreditoElectronica',
  notaDebito: 'NotaDebitoElectronica',
  facturaCompra: 'FacturaElectronicaCompra',
  facturaExportacion: 'FacturaElectronicaExportacion',
  reciboPago: 'ReciboElectronicoPago',
  mensajeReceptor: 'MensajeReceptor',
};

// Código de tipo de comprobante que forma parte del consecutivo de 20 dígitos.
export const TIPO_DOC = {
  factura: '01',
  notaDebito: '02',
  notaCredito: '03',
  tiquete: '04',
  mensajeReceptor: '05',
  facturaCompra: '08',
  facturaExportacion: '09',
  reciboPago: '10',
};

export const POLICY = {
  url: 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/Resoluci%C3%B3n_General_sobre_disposiciones_t%C3%A9cnicas_comprobantes_electr%C3%B3nicos_para_efectos_tributarios.pdf',
  // Hash SHA-1 del PDF de la resolución (política de firma v4.4).
  hash: 'Ohixl6upD6av8N7pEvDABhEL6hM=',
  digestAlgorithm: 'http://www.w3.org/2000/09/xmldsig#sha1',
  description: 'Politica de Firma Factura Electronica',
};

export const ALG = {
  excC14N: 'http://www.w3.org/2001/10/xml-exc-c14n#',
  c14n: 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315',
  rsaSha256: 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
  sha256: 'http://www.w3.org/2001/04/xmlenc#sha256',
  enveloped: 'http://www.w3.org/2000/09/xmldsig#enveloped-signature',
  xadesSignedProps: 'http://uri.etsi.org/01903#SignedProperties',
};

export const DS_NS = 'http://www.w3.org/2000/09/xmldsig#';
export const XADES_NS = 'http://uri.etsi.org/01903/v1.3.2#';

// Ambientes de Hacienda. El sandbox usa realm rut-stag y client_id api-stag.
export const ENVIRONMENTS = {
  sandbox: {
    idpUrl: 'https://idp.comprobanteselectronicos.go.cr/auth/realms/rut-stag/protocol/openid-connect/token',
    apiBase: 'https://api-sandbox.comprobanteselectronicos.go.cr/recepcion/v1',
    clientId: 'api-stag',
  },
  production: {
    idpUrl: 'https://idp.comprobanteselectronicos.go.cr/auth/realms/rut/protocol/openid-connect/token',
    apiBase: 'https://api.comprobanteselectronicos.go.cr/recepcion/v1',
    clientId: 'api-prod',
  },
};
