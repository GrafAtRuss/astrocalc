package ru.ermakov.astrocalc;

import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.ServiceConnection;
import android.content.pm.PackageInfo;
import android.content.pm.PackageManager;
import android.content.pm.ResolveInfo;
import android.content.pm.Signature;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.IBinder;
import android.os.Parcel;
import android.os.RemoteException;

import java.security.MessageDigest;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicReference;

/**
 * Reads the signed-in account from the preinstalled RuStore client
 * (ru.vk.store) through the same binder the official user-profile SDK uses.
 */
public final class RuStoreAccount {
    private static final String STORE = "ru.vk.store";
    private static final String ACTION = "ru.vk.store.provider.user.RemoteUserProfileProvider";
    private static final String PROVIDER = "ru.vk.store.provider.user.UserProfileProvider";
    private static final String CALLBACK = "ru.vk.store.provider.user.UserProfileProviderCallback";

    private RuStoreAccount() {
    }

    public static String read(Context context) {
        boolean installed = isInstalled(context);
        if (!installed) {
            return "{\"installed\":false,\"authorized\":false,\"code\":\"\"}";
        }
        Intent intent = new Intent(ACTION);
        intent.setPackage(STORE);
        try {
            PackageManager manager = context.getPackageManager();
            List<ResolveInfo> services = manager.queryIntentServices(intent, 0);
            if (services != null && !services.isEmpty() && services.get(0).serviceInfo != null) {
                ResolveInfo info = services.get(0);
                intent.setComponent(new ComponentName(info.serviceInfo.packageName, info.serviceInfo.name));
            }
        } catch (Exception ignored) {
            // Bind by action and package if the component lookup is hidden.
        }

        CountDownLatch ready = new CountDownLatch(1);
        AtomicReference<String> payload = new AtomicReference<String>();
        ServiceConnection connection = new ServiceConnection() {
            @Override
            public void onServiceConnected(ComponentName name, IBinder service) {
                ask(context, service, payload, ready);
            }

            @Override
            public void onServiceDisconnected(ComponentName name) {
            }

            @Override
            public void onNullBinding(ComponentName name) {
                payload.set(error(true, "RuStore не отдал профиль. Обновите клиент RuStore."));
                ready.countDown();
            }
        };

        boolean bound;
        try {
            bound = context.bindService(intent, connection, Context.BIND_AUTO_CREATE);
        } catch (Exception error) {
            return error(true, error.getMessage() == null ? "bind" : error.getMessage());
        }
        if (!bound) {
            return error(true, "Служба профиля RuStore недоступна. Откройте RuStore и войдите в аккаунт.");
        }
        try {
            if (!ready.await(8, TimeUnit.SECONDS) && payload.get() == null) {
                payload.set(error(true, "RuStore не ответил. Войдите в аккаунт и откройте приложение снова."));
            }
        } catch (InterruptedException interrupted) {
            Thread.currentThread().interrupt();
            payload.set(error(true, "interrupted"));
        }
        try {
            context.unbindService(connection);
        } catch (Exception ignored) {
            // Already unbound.
        }
        String result = payload.get();
        return result == null ? error(true, "empty") : result;
    }

    public static void open(Context context) {
        Intent auth = new Intent(Intent.ACTION_VIEW, Uri.parse("rustore://auth/"));
        auth.setPackage(STORE);
        auth.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        try {
            context.startActivity(auth);
            return;
        } catch (Exception ignored) {
            // Fall through to the store itself, then the site.
        }
        Intent launch = context.getPackageManager().getLaunchIntentForPackage(STORE);
        if (launch != null) {
            launch.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            try {
                context.startActivity(launch);
                return;
            } catch (Exception ignored) {
                // Fall through.
            }
        }
        Intent web = new Intent(Intent.ACTION_VIEW, Uri.parse("https://www.rustore.ru/"));
        web.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        try {
            context.startActivity(web);
        } catch (Exception ignored) {
            // Nothing else to open.
        }
    }

    private static void ask(Context context, IBinder service, AtomicReference<String> payload, CountDownLatch ready) {
        Parcel data = Parcel.obtain();
        Parcel reply = Parcel.obtain();
        String fingerprint = fingerprint(context);
        try {
            data.writeInterfaceToken(PROVIDER);
            data.writeString(context.getPackageName());
            data.writeStrongBinder(new ProfileCallback(payload, ready, fingerprint));
            service.transact(1, data, reply, 0);
            reply.readException();
        } catch (Exception error) {
            payload.set(error(true, error.getMessage() == null ? "transact" : error.getMessage(), "", fingerprint));
            ready.countDown();
        } finally {
            reply.recycle();
            data.recycle();
        }
    }

    private static boolean isInstalled(Context context) {
        try {
            PackageInfo info = context.getPackageManager().getPackageInfo(STORE, 0);
            return info != null;
        } catch (Exception error) {
            return false;
        }
    }

    private static String account(long userId, long vkId) {
        long id = vkId > 0 ? vkId : userId;
        if (id <= 0) {
            return "";
        }
        String prefix = vkId > 0 ? "vk" : "rs";
        String number = Long.toString(id);
        while (number.length() < 10) {
            number = "0" + number;
        }
        String code = prefix + number;
        if (code.length() > 64) {
            code = code.substring(0, 64);
        }
        return code;
    }

    private static String success(long userId, long vkId) {
        String code = account(userId, vkId);
        String label = "RuStore " + userId + " VK " + vkId;
        return "{\"installed\":true,\"authorized\":" + (code.isEmpty() ? "false" : "true")
                + ",\"userId\":" + userId
                + ",\"vkId\":" + vkId
                + ",\"code\":" + json(code)
                + ",\"label\":" + json(label)
                + "}";
    }

    private static String error(boolean installed, String message) {
        return error(installed, message, "", "");
    }

    private static String error(boolean installed, String message, String reason, String fingerprint) {
        return "{\"installed\":" + installed + ",\"authorized\":false,\"code\":\"\",\"reason\":" + json(reason)
                + ",\"fingerprint\":" + json(fingerprint)
                + ",\"error\":" + json(message) + "}";
    }

    private static String json(String value) {
        if (value == null) {
            return "\"\"";
        }
        StringBuilder builder = new StringBuilder("\"");
        for (int i = 0; i < value.length(); i++) {
            char symbol = value.charAt(i);
            switch (symbol) {
                case '"':
                    builder.append("\\\"");
                    break;
                case '\\':
                    builder.append("\\\\");
                    break;
                case '\n':
                    builder.append("\\n");
                    break;
                default:
                    if (symbol < 0x20) {
                        builder.append(' ');
                    } else {
                        builder.append(symbol);
                    }
            }
        }
        builder.append('"');
        return builder.toString();
    }

    private static String fingerprint(Context context) {
        try {
            PackageManager manager = context.getPackageManager();
            Signature signature;
            if (Build.VERSION.SDK_INT >= 28) {
                PackageInfo info = manager.getPackageInfo(context.getPackageName(), PackageManager.GET_SIGNING_CERTIFICATES);
                signature = info.signingInfo.getApkContentsSigners()[0];
            } else {
                PackageInfo info = manager.getPackageInfo(context.getPackageName(), PackageManager.GET_SIGNATURES);
                signature = info.signatures[0];
            }
            byte[] hash = MessageDigest.getInstance("SHA-256").digest(signature.toByteArray());
            StringBuilder builder = new StringBuilder();
            for (int i = 0; i < hash.length; i++) {
                if (i > 0) {
                    builder.append(':');
                }
                builder.append(String.format(Locale.US, "%02X", hash[i] & 0xff));
            }
            return builder.toString();
        } catch (Exception error) {
            return "";
        }
    }

    private static final class ProfileCallback extends android.os.Binder {
        private final AtomicReference<String> payload;
        private final CountDownLatch ready;
        private final String fingerprint;

        ProfileCallback(AtomicReference<String> payload, CountDownLatch ready, String fingerprint) {
            this.payload = payload;
            this.ready = ready;
            this.fingerprint = fingerprint;
            attachInterface(null, CALLBACK);
        }

        @Override
        protected boolean onTransact(int code, Parcel data, Parcel reply, int flags) throws RemoteException {
            if (code == INTERFACE_TRANSACTION) {
                reply.writeString(CALLBACK);
                return true;
            }
            if (code == 1 || code == 2) {
                data.enforceInterface(CALLBACK);
            }
            if (code == 1) {
                Bundle bundle = null;
                if (data.readInt() != 0) {
                    bundle = Bundle.CREATOR.createFromParcel(data);
                }
                long userId = bundle == null ? 0 : bundle.getLong("userId");
                long vkId = bundle == null ? 0 : bundle.getLong("vkId");
                payload.set(success(userId, vkId));
                ready.countDown();
                reply.writeNoException();
                return true;
            }
            if (code == 2) {
                int errorCode = data.readInt();
                String message = data.readString();
                String raw = message == null ? "" : message;
                String lower = raw.toLowerCase(Locale.US);
                String reason = "";
                String text = raw.isEmpty() ? "RuStore: " + errorCode : raw;
                if (errorCode == 1001) {
                    reason = "login";
                    text = "Войдите в аккаунт RuStore.";
                } else if (lower.contains("verif") || lower.contains("signature")) {
                    reason = "unverified";
                    text = "RuStore не отдаёт аккаунт: приложение не прошло модерацию или подпись APK не совпадает с версией в консоли.";
                }
                payload.set(error(true, text, reason, fingerprint));
                ready.countDown();
                reply.writeNoException();
                return true;
            }
            return super.onTransact(code, data, reply, flags);
        }
    }
}
