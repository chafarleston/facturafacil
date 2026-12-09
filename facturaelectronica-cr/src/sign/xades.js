// Firma XAdES-EPES enveloped para Hacienda (Costa Rica), v4.4.
// Basada en xml-crypto: Exclusive C14N, RSA-SHA256, referencias al documento,
// a SignedProperties y a KeyInfo, e inclusión de la política de firma.

import crypto from 'node:crypto';
import { SignedXml } from 'xml-crypto';
import { DOMParser } from '@xmldom/xmldom';
import forge from 'node-forge';
import { ALG, DS_NS, POLICY, XADES_NS } from '../constants.js';
import { crDateTime, esc } from '../xml/common.js';

function b64(buf) {
  return Buffer.from(buf).toString('base64');
}

function normalizeIssuer(issuer) {
  return String(issuer || '')
    .split(/\r?\n/)
    .map((s) => s.trim())
    .filter(Boolean)
    .join(',');
}

function randomId(prefix) {
  return `${prefix}-${Date.now()}-${Math.floor(Math.random() * 1e6)}`;
}

/**
 * Carga un certificado PKCS#12 (.p12/.pfx) y extrae la llave privada en PEM.
 * @param {Buffer|Uint8Array} buffer
 * @param {string} pin
 */
export function loadP12(buffer, pin) {
  const input = Buffer.isBuffer(buffer) ? buffer : Buffer.from(buffer);
  const der = forge.util.createBuffer(input.toString('binary'));
  const p12Asn1 = forge.asn1.fromDer(der);
  const p12 = forge.pkcs12.pkcs12FromAsn1(p12Asn1, pin);

  const certBags = p12.getBags({ bagType: forge.pki.oids.certBag })[forge.pki.oids.certBag] || [];
  if (certBags.length === 0) throw new Error('El certificado .p12 no contiene un certificado X509');
  const cert = certBags[0].cert;

  let keyBags = p12.getBags({ bagType: forge.pki.oids.pkcs8ShroudedKeyBag })[forge.pki.oids.pkcs8ShroudedKeyBag] || [];
  if (keyBags.length === 0) {
    keyBags = p12.getBags({ bagType: forge.pki.oids.keyBag })[forge.pki.oids.keyBag] || [];
  }
  if (keyBags.length === 0) throw new Error('El certificado .p12 no contiene una llave privada');
  const privateKey = keyBags[0].key;

  return {
    certPem: forge.pki.certificateToPem(cert),
    keyPem: forge.pki.privateKeyToPem(privateKey),
  };
}

function buildQualifyingProperties({ certPem, signatureId, signedPropsId, policy, signerRole, signingTime }) {
  const x509 = new crypto.X509Certificate(certPem);
  const certDigest = b64(crypto.createHash('sha256').update(Buffer.from(x509.raw)).digest());
  const serialDec = BigInt('0x' + x509.serialNumber).toString(10);
  const issuerName = normalizeIssuer(x509.issuer);
  const time = signingTime ? crDateTime(signingTime) : crDateTime(new Date());

  const signerRoleXml = signerRole
    ? `<xades:SignerRole><xades:ClaimedRoles><xades:ClaimedRole>${esc(signerRole)}</xades:ClaimedRole></xades:ClaimedRoles></xades:SignerRole>`
    : '';

  return (
    `<xades:QualifyingProperties xmlns:xades="${XADES_NS}" xmlns:ds="${DS_NS}" Target="#${esc(signatureId)}">` +
    `<xades:SignedProperties Id="${esc(signedPropsId)}">` +
    `<xades:SignedSignatureProperties>` +
    `<xades:SigningTime>${time}</xades:SigningTime>` +
    `<xades:SigningCertificate>` +
    `<xades:Cert>` +
    `<xades:CertDigest><ds:DigestMethod Algorithm="${ALG.sha256}"/><ds:DigestValue>${certDigest}</ds:DigestValue></xades:CertDigest>` +
    `<xades:IssuerSerial><ds:X509IssuerName>${esc(issuerName)}</ds:X509IssuerName><ds:X509SerialNumber>${serialDec}</ds:X509SerialNumber></xades:IssuerSerial>` +
    `</xades:Cert>` +
    `</xades:SigningCertificate>` +
    `<xades:SignaturePolicyIdentifier>` +
    `<xades:SignaturePolicyId>` +
    `<xades:SigPolicyId><xades:Identifier>${esc(policy.url)}</xades:Identifier><xades:Description>${esc(policy.description)}</xades:Description></xades:SigPolicyId>` +
    `<xades:SigPolicyHash><ds:DigestMethod Algorithm="${policy.digestAlgorithm}"/><ds:DigestValue>${policy.hash}</ds:DigestValue></xades:SigPolicyHash>` +
    `</xades:SignaturePolicyId>` +
    `</xades:SignaturePolicyIdentifier>` +
    signerRoleXml +
    `</xades:SignedSignatureProperties>` +
    `</xades:SignedProperties>` +
    `</xades:QualifyingProperties>`
  );
}

/**
 * Firma un XML ya construido con XAdES-EPES.
 * @param {string} xml Documento XML sin firmar.
 * @param {object} opts
 * @param {string} opts.certPem Certificado X509 en PEM.
 * @param {string} opts.keyPem Llave privada en PEM.
 * @param {object} [opts.policy] Política de firma (por defecto POLICY v4.4).
 * @param {string} [opts.signerRole='Emisor'] Rol del firmante.
 * @param {Date|string} [opts.signingTime] Momento de firma (por defecto ahora).
 * @returns {string} XML firmado.
 */
export function signXml(xml, opts = {}) {
  const { certPem, keyPem } = opts;
  if (!certPem || !keyPem) throw new Error('signXml requiere certPem y keyPem');
  const policy = { ...POLICY, ...(opts.policy ?? {}) };

  const signatureId = randomId('Signature');
  const keyInfoId = `${signatureId}-KeyInfo`;
  const signedPropsId = `${signatureId}-SignedProperties`;

  const qualifying = buildQualifyingProperties({
    certPem,
    signatureId,
    signedPropsId,
    policy,
    signerRole: opts.signerRole === undefined ? 'Emisor' : opts.signerRole,
    signingTime: opts.signingTime,
  });

  const sig = new SignedXml({
    privateKey: keyPem,
    publicCert: certPem,
    signatureAlgorithm: ALG.rsaSha256,
    canonicalizationAlgorithm: ALG.excC14N,
    keyInfoAttributes: { Id: keyInfoId },
    objects: [{ content: qualifying }],
  });

  sig.addReference({
    xpath: '/*',
    transforms: [ALG.enveloped, ALG.excC14N],
    digestAlgorithm: ALG.sha256,
    isEmptyUri: true,
  });
  sig.addReference({
    xpath: "//*[local-name()='SignedProperties']",
    type: ALG.xadesSignedProps,
    transforms: [ALG.excC14N],
    digestAlgorithm: ALG.sha256,
  });
  sig.addReference({
    xpath: "//*[local-name()='KeyInfo']",
    transforms: [ALG.excC14N],
    digestAlgorithm: ALG.sha256,
  });

  sig.computeSignature(xml, {
    prefix: 'ds',
    attrs: { Id: signatureId },
    location: { reference: '/*', action: 'append' },
  });

  return sig.getSignedXml();
}

function extractSignature(signedXml) {
  const start = signedXml.indexOf('<ds:Signature');
  if (start === -1) throw new Error('El XML no contiene una firma ds:Signature');
  const endTag = '</ds:Signature>';
  const end = signedXml.lastIndexOf(endTag);
  if (end === -1) throw new Error('La firma ds:Signature no está cerrada');
  return signedXml.slice(start, end + endTag.length);
}

/**
 * Verifica la firma de un XML firmado usando su propio certificado o uno dado.
 * @param {string} signedXml
 * @param {object} [opts]
 * @param {string} [opts.certPem] Certificado a usar para validar.
 */
export function verifyXml(signedXml, opts = {}) {
  const signature = extractSignature(signedXml);
  let certPem = opts.certPem;

  if (!certPem) {
    // Sin certificado explícito, usar el X509Certificate embebido en KeyInfo.
    const signatureDoc = new DOMParser().parseFromString(signature, 'text/xml');
    const keyInfo = signatureDoc.getElementsByTagNameNS(DS_NS, 'KeyInfo')[0] ?? null;
    certPem = SignedXml.getCertFromKeyInfo(keyInfo) ?? undefined;
  }

  if (!certPem) {
    throw new Error('No se pudo obtener el certificado para verificar la firma');
  }

  const verifier = new SignedXml({ publicCert: certPem });
  verifier.loadSignature(signature);
  return verifier.checkSignature(signedXml);
}
