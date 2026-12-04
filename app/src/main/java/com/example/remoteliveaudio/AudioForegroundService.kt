package com.example.remoteliveaudio

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.os.Build
import android.os.IBinder
import androidx.core.app.NotificationCompat

/**
 * Foreground mic service (SPEC section 5, ch. 14).
 *
 * Long sessions run here so audio capture survives screen lock and the app
 * going to the background. v2.2: the notification channel is IMPORTANCE_NONE
 * (new channel ID so the change applies even on update installs — Android
 * never changes an existing channel's importance), so NO notification card
 * appears in the shade. The service still posts the notification (a
 * foreground service must), it is just not displayed. What REMAINS visible:
 * the Android mic Privacy Indicator (green dot — system-owned, NEVER
 * hidden) and the in-app LIVE banner with STOP LIVE SESSION. Stopping is
 * via the app (Phone A) or Phone B's STOP SESSION REQUEST button — the
 * shade's Stop action is gone together with the card. There is no
 * background/covert listening: the service only runs while a session is
 * LIVE on Phone A, after consent.
 */
class AudioForegroundService : Service() {

    companion object {
        /** v2.2: new channel ID — Android never changes an existing
         *  channel's importance, so a new ID is how the NONE importance
         *  takes effect even when the APK is installed over the old one. */
        const val CHANNEL_ID = "live_audio_session_v2"
        const val NOTIFICATION_ID = 1001

        const val ACTION_START = "com.example.remoteliveaudio.ACTION_START_LIVE"
        const val ACTION_STOP = "com.example.remoteliveaudio.ACTION_STOP_LIVE"
        const val EXTRA_SESSION_LABEL = "session_label"

        /** Called by the UI when a session goes LIVE on Phone A. */
        fun start(context: Context, sessionLabel: String) {
            val intent = Intent(context, AudioForegroundService::class.java).apply {
                action = ACTION_START
                putExtra(EXTRA_SESSION_LABEL, sessionLabel)
            }
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                context.startForegroundService(intent)
            } else {
                context.startService(intent)
            }
        }

        /** Called by the UI to stop the session. Uses stopService (not a start)
         *  so it also works when the app is in the background — e.g. when
         *  Phone B stops the session while Phone A is locked. */
        fun stop(context: Context) {
            context.stopService(Intent(context, AudioForegroundService::class.java))
        }
    }

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        when (intent?.action) {
            ACTION_START -> {
                createChannel()
                val label = intent.getStringExtra(EXTRA_SESSION_LABEL)
                    ?: getString(R.string.live_notification_text)
                startForeground(NOTIFICATION_ID, buildNotification(label))
            }
            ACTION_STOP -> {
                // Programmatic stop from MainActivity.teardownCall().
                stopForeground(STOP_FOREGROUND_REMOVE)
                stopSelf()
            }
        }
        // If the system kills us, do NOT restart silently — a live mic session
        // must never resume without the user starting it again.
        return START_NOT_STICKY
    }

    private fun createChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            // v2.2: IMPORTANCE_NONE — no card in the notification shade.
            // The notification is still posted (a foreground service must
            // post one); it is just not displayed. The Android mic Privacy
            // Indicator still shows while the mic is live.
            val channel = NotificationChannel(
                CHANNEL_ID,
                getString(R.string.notification_channel_name),
                NotificationManager.IMPORTANCE_NONE,
            ).apply {
                description = getString(R.string.notification_channel_description)
            }
            getSystemService(NotificationManager::class.java)?.createNotificationChannel(channel)
        }
    }

    private fun buildNotification(label: String): Notification {
        val openApp = PendingIntent.getActivity(
            this, 0,
            Intent(this, MainActivity::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        // The Stop action opens MainActivity with ACTION_STOP_LIVE so the session
        // is revoked/stopped in Firestore (not just the service killed) — the
        // other phone is told immediately through its listener.
        val stopIntent = PendingIntent.getActivity(
            this, 1,
            Intent(this, MainActivity::class.java).apply {
                action = MainActivity.ACTION_STOP_LIVE
            },
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        return NotificationCompat.Builder(this, CHANNEL_ID)
            .setContentTitle(getString(R.string.live_notification_title))
            .setContentText(label)
            .setSmallIcon(android.R.drawable.ic_btn_speak_now)
            .setContentIntent(openApp)
            .setOngoing(true)
            .addAction(
                android.R.drawable.ic_media_pause,
                "Stop",
                stopIntent,
            )
            .build()
    }
}
