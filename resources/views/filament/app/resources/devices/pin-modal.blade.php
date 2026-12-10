@props(['pin' => null])

<div
    x-data="{
        pin: @js($pin ?? ''),
        copied: false,
        setPin(val) {
            this.pin = val || '';
            this.copied = false;
        },
        async copyPin() {
            if (!this.pin) return;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.pin);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = this.pin;
                    ta.setAttribute('readonly', '');
                    ta.style.cssText = 'position:fixed;left:-9999px;';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                this.copied = true;
                setTimeout(() => (this.copied = false), 2000);
            } catch (e) {
                console.error('Error al copiar el PIN:', e);
            }
        }
    }"
    x-on:device-pin-generated.window="setPin($event.detail?.pin ?? $event.detail?.[0]?.pin ?? '')"
    class="kiosk-pin-wrap">
    <style>
        .kiosk-pin-wrap {
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-width: 100%;
        }

        .kiosk-pin-warn {
            background: #f5e6c8;
            border: 1px solid #d6b47c;
            color: #4a3210;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
        }

        .kiosk-pin-box {
            background: #3730a3;
            border: 1px solid #6366f1;
            padding: 22px 16px;
            border-radius: 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 16px;
        }

        .kiosk-pin-code {
            color: #eef2ff;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 40px;
            font-weight: 800;
            letter-spacing: 0.18em;
            line-height: 1;
            word-break: break-all;
        }

        .kiosk-pin-btn {
            background: #6366f1;
            color: #fff;
            border: 1px solid #a5b4fc;
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 600;
            cursor: pointer;
        }

        .kiosk-pin-btn.is-copied {
            background: #059669;
            border-color: #6ee7b7;
        }

        @media (max-width: 640px) {
            .kiosk-pin-code {
                font-size: 32px;
            }

            .kiosk-pin-btn {
                width: 100%;
            }
        }
    </style>

    <div class="kiosk-pin-warn">{{ __('devices.pin_warning') }}</div>

    <div class="kiosk-pin-box">
        <span class="kiosk-pin-code" x-text="pin ? pin.split('').join(' ') : ''"></span>
        <button type="button" class="kiosk-pin-btn" :class="{ 'is-copied': copied }" x-on:click="copyPin()" x-text="copied ? @js(__('devices.copied')) : @js(__('actions.copy'))"></button>
    </div>
</div>
