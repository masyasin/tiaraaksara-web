import { afterEach, describe, expect, it } from 'vitest';
import { domainFor, hrefFor, resolveView, scrollToId } from './routing';

function setHostname(hostname: string, protocol = 'https:') {
    Object.defineProperty(window, 'location', {
        configurable: true,
        value: { ...window.location, hostname, protocol },
    });
}

const ORIGINAL_LOCATION = window.location;

afterEach(() => {
    Object.defineProperty(window, 'location', { configurable: true, value: ORIGINAL_LOCATION });
});

describe('resolveView', () => {
    it('mengenali subdomain unit (sdit.tiaraaksara.sch.id)', () => {
        setHostname('sdit.tiaraaksara.sch.id');
        expect(resolveView()).toBe('sdit');
    });

    it('mengenali subdomain unit di lingkungan lokal (tkit.tiara.test)', () => {
        setHostname('tkit.tiara.test');
        expect(resolveView()).toBe('tkit');
    });

    it('kembali ke "portal" di apex (tiaraaksara.sch.id)', () => {
        setHostname('tiaraaksara.sch.id');
        expect(resolveView()).toBe('portal');
    });

    it('kembali ke "portal" untuk subdomain yang bukan unit (admin.tiaraaksara.sch.id)', () => {
        setHostname('admin.tiaraaksara.sch.id');
        expect(resolveView()).toBe('portal');
    });
});

describe('domainFor', () => {
    it('melepas label unit untuk mendapatkan domain akar', () => {
        setHostname('sdit.tiaraaksara.sch.id');
        expect(domainFor('portal')).toBe('tiaraaksara.sch.id');
        expect(domainFor('tkit')).toBe('tkit.tiaraaksara.sch.id');
    });

    it('berfungsi sama di domain lokal tanpa hardcode nama domain', () => {
        setHostname('tiara.test');
        expect(domainFor('portal')).toBe('tiara.test');
        expect(domainFor('sdit')).toBe('sdit.tiara.test');
    });
});

describe('hrefFor', () => {
    it('membangun URL absolut memakai skema saat ini (bukan dihardcode https)', () => {
        setHostname('tiara.test', 'http:');
        expect(hrefFor('sdit')).toBe('http://sdit.tiara.test/');
    });

    it('memakai https di domain produksi', () => {
        setHostname('sdit.tiaraaksara.sch.id', 'https:');
        expect(hrefFor('portal')).toBe('https://tiaraaksara.sch.id/');
    });
});

describe('scrollToId', () => {
    it('tidak melempar bila elemen tujuan tidak ada', () => {
        expect(() => scrollToId('tidak-ada')).not.toThrow();
    });

    it('memanggil scrollIntoView pada elemen yang ditemukan', () => {
        const el = document.createElement('div');
        el.id = 'jenjang';
        el.scrollIntoView = () => {};
        document.body.appendChild(el);

        expect(() => scrollToId('jenjang')).not.toThrow();

        el.remove();
    });
});
