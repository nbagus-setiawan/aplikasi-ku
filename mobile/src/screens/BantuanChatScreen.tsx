import * as Clipboard from 'expo-clipboard';
import {
  RecordingPresets,
  requestRecordingPermissionsAsync,
  setAudioModeAsync,
  useAudioPlayer,
  useAudioPlayerStatus,
  useAudioRecorder,
} from 'expo-audio';
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  FlatList,
  Keyboard,
  KeyboardAvoidingView,
  Modal,
  PanResponder,
  Platform,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useFocusEffect, useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Check,
  CheckCheck,
  Copy,
  CornerUpLeft,
  Mic,
  Pause,
  Play,
  Send,
  Trash2,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { BantuanPesanItem } from '../types/api';

function formatSeconds(sec: number): string {
  const safe = Math.max(0, Math.floor(sec));
  const m = Math.floor(safe / 60);
  const s = safe % 60;
  return `${m}:${String(s).padStart(2, '0')}`;
}

function TypingDotsBubble() {
  const dot1 = useRef(new Animated.Value(0.35)).current;
  const dot2 = useRef(new Animated.Value(0.35)).current;
  const dot3 = useRef(new Animated.Value(0.35)).current;

  useEffect(() => {
    const pulse = (val: Animated.Value, delay: number) =>
      Animated.loop(
        Animated.sequence([
          Animated.delay(delay),
          Animated.timing(val, { toValue: 1, duration: 320, useNativeDriver: true }),
          Animated.timing(val, { toValue: 0.35, duration: 320, useNativeDriver: true }),
        ])
      );

    const a1 = pulse(dot1, 0);
    const a2 = pulse(dot2, 160);
    const a3 = pulse(dot3, 320);
    a1.start();
    a2.start();
    a3.start();
    return () => {
      a1.stop();
      a2.stop();
      a3.stop();
    };
  }, [dot1, dot2, dot3]);

  return (
    <View style={[styles.bubbleRow, styles.bubbleRowLeft]}>
      <View style={[styles.bubble, styles.bubbleOther, styles.typingBubble]}>
        <Animated.View style={[styles.typingDot, { opacity: dot1 }]} />
        <Animated.View style={[styles.typingDot, { opacity: dot2 }]} />
        <Animated.View style={[styles.typingDot, { opacity: dot3 }]} />
      </View>
    </View>
  );
}

function VoiceNotePlayer({
  uri,
  durationSec,
  isMine,
}: {
  uri: string;
  durationSec: number;
  isMine: boolean;
}) {
  const player = useAudioPlayer(uri);
  const status = useAudioPlayerStatus(player);

  useEffect(() => {
    if (status.didJustFinish) {
      player.pause();
      void player.seekTo(0);
    }
  }, [player, status.didJustFinish]);

  const totalSec =
    status.duration && status.duration > 0 ? status.duration : durationSec || 0;
  const currentSec = status.currentTime || 0;
  const progress =
    totalSec > 0 ? Math.min(1, Math.max(0, currentSec / totalSec)) : 0;

  const togglePlay = async () => {
    try {
      await setAudioModeAsync({
        allowsRecording: false,
        playsInSilentMode: true,
      });
      if (status.playing) {
        player.pause();
      } else {
        if (totalSec > 0 && currentSec >= totalSec - 0.25) {
          await player.seekTo(0);
        }
        player.play();
      }
    } catch {
      Alert.alert('Gagal Memutar', 'Tidak dapat memutar pesan suara.');
    }
  };

  return (
    <View style={styles.vnWrap}>
      <TouchableOpacity
        style={[
          styles.vnPlayBtn,
          isMine ? styles.vnPlayBtnMine : styles.vnPlayBtnOther,
        ]}
        onPress={() => void togglePlay()}
        activeOpacity={0.8}
      >
        {status.playing ? (
          <Pause
            size={15}
            color={isMine ? COLORS.hijau800 : COLORS.putih}
            fill={isMine ? COLORS.hijau800 : COLORS.putih}
          />
        ) : (
          <Play
            size={15}
            color={isMine ? COLORS.hijau800 : COLORS.putih}
            fill={isMine ? COLORS.hijau800 : COLORS.putih}
          />
        )}
      </TouchableOpacity>

      <View style={styles.vnTrackWrap}>
        <View
          style={[
            styles.vnTrackBg,
            {
              backgroundColor: isMine
                ? 'rgba(255,255,255,0.28)'
                : 'rgba(20,83,45,0.16)',
            },
          ]}
        >
          <View
            style={[
              styles.vnTrackFill,
              {
                width: `${Math.round(progress * 100)}%`,
                backgroundColor: isMine ? COLORS.emas400 : COLORS.hijau800,
              },
            ]}
          />
        </View>
        <Text
          style={[
            styles.vnDuration,
            { color: isMine ? 'rgba(255,255,255,0.82)' : COLORS.tintaLembut },
          ]}
        >
          {status.playing
            ? formatSeconds(currentSec)
            : formatSeconds(totalSec)}
        </Text>
      </View>
    </View>
  );
}

function SwipeableMessageRow({
  children,
  onSwipeReply,
}: {
  children: React.ReactNode;
  onSwipeReply: () => void;
}) {
  const translateX = useRef(new Animated.Value(0)).current;
  const triggeredRef = useRef(false);

  const panResponder = useMemo(
    () =>
      PanResponder.create({
        onMoveShouldSetPanResponder: (_evt, g) =>
          g.dx > 10 && Math.abs(g.dx) > Math.abs(g.dy) * 1.4,
        onPanResponderMove: (_evt, g) => {
          const clamped = Math.min(62, Math.max(0, g.dx));
          translateX.setValue(clamped);
          if (clamped >= 42) {
            triggeredRef.current = true;
          }
        },
        onPanResponderRelease: () => {
          if (triggeredRef.current) {
            triggeredRef.current = false;
            onSwipeReply();
          }
          Animated.spring(translateX, {
            toValue: 0,
            useNativeDriver: true,
            bounciness: 6,
          }).start();
        },
        onPanResponderTerminate: () => {
          triggeredRef.current = false;
          Animated.spring(translateX, {
            toValue: 0,
            useNativeDriver: true,
          }).start();
        },
      }),
    [onSwipeReply, translateX]
  );

  const iconOpacity = translateX.interpolate({
    inputRange: [0, 20, 48],
    outputRange: [0, 0.6, 1],
    extrapolate: 'clamp',
  });

  return (
    <View style={styles.swipeWrap}>
      <Animated.View style={[styles.swipeReplyIcon, { opacity: iconOpacity }]}>
        <CornerUpLeft size={16} color={COLORS.hijau800} strokeWidth={2.2} />
      </Animated.View>
      <Animated.View
        {...panResponder.panHandlers}
        style={{ transform: [{ translateX }] }}
      >
        {children}
      </Animated.View>
    </View>
  );
}

export function BantuanChatScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const { user, refreshUnreadCounts } = useAuth();

  const peerUserId: number | undefined = route.params?.peerUserId;
  const targetUserId: number | undefined = route.params?.targetUserId;
  const targetName: string | undefined = route.params?.targetName;
  const targetRole: string | undefined = route.params?.targetRole;
  const isDirectMode = Boolean(peerUserId);
  const isAdminReplyMode = Boolean(!isDirectMode && targetUserId && user?.role === 'admin_super');

  const chatGetEndpoint = isDirectMode
    ? `/pesan/chat/${peerUserId}`
    : isAdminReplyMode
    ? `/bantuan/threads/${targetUserId}`
    : '/bantuan';
  const chatPostEndpoint = chatGetEndpoint;
  const chatTypingEndpoint = isDirectMode
    ? `/pesan/chat/${peerUserId}/typing`
    : isAdminReplyMode
    ? `/bantuan/threads/${targetUserId}/typing`
    : '/bantuan/typing';

  const [messages, setMessages] = useState<BantuanPesanItem[]>([]);
  const [text, setText] = useState('');
  const [loading, setLoading] = useState(true);
  const [sending, setSending] = useState(false);
  const [peerOnline, setPeerOnline] = useState(false);
  const [peerTyping, setPeerTyping] = useState(false);
  const [keyboardOffset, setKeyboardOffset] = useState(0);

  const [replyingTo, setReplyingTo] = useState<BantuanPesanItem | null>(null);
  const [selectedMsg, setSelectedMsg] = useState<BantuanPesanItem | null>(null);

  const [isRecording, setIsRecording] = useState(false);
  const [recordSec, setRecordSec] = useState(0);
  const audioRecorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);

  const containerRef = useRef<React.ComponentRef<typeof View>>(null);
  const flatListRef = useRef<FlatList<BantuanPesanItem>>(null);
  const inputRef = useRef<React.ComponentRef<typeof TextInput>>(null);
  const lastTypingPingRef = useRef(0);
  const timeoutsRef = useRef<ReturnType<typeof setTimeout>[]>([]);

  const scheduleTimeout = useCallback((fn: () => void, ms: number) => {
    const id = setTimeout(() => {
      timeoutsRef.current = timeoutsRef.current.filter((t) => t !== id);
      fn();
    }, ms);
    timeoutsRef.current.push(id);
    return id;
  }, []);

  useEffect(() => {
    return () => {
      timeoutsRef.current.forEach((t) => clearTimeout(t));
      timeoutsRef.current = [];
    };
  }, []);

  useEffect(() => {
    const showEvt = Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const hideEvt = Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';

    const showSub = Keyboard.addListener(showEvt, (e) => {
      if (Platform.OS === 'android') {
        const kbTop = e.endCoordinates?.screenY ?? 0;
        const kbHeight = e.endCoordinates?.height ?? 0;
        scheduleTimeout(() => {
          if (containerRef.current && kbTop > 0) {
            containerRef.current.measureInWindow(
              (_x: number, y: number, _w: number, h: number) => {
                const containerBottom = y + h;
                const overlap = containerBottom - kbTop;
                setKeyboardOffset(overlap > 4 ? overlap + 8 : 0);
              }
            );
          } else {
            setKeyboardOffset(kbHeight);
          }
          flatListRef.current?.scrollToEnd({ animated: true });
        }, 60);
      } else {
        scheduleTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 80);
      }
    });
    const hideSub = Keyboard.addListener(hideEvt, () => {
      if (Platform.OS === 'android') {
        setKeyboardOffset(0);
      }
    });

    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, [scheduleTimeout]);

  useEffect(() => {
    if (!isRecording) return;
    const t = setInterval(() => {
      setRecordSec((s) => s + 1);
    }, 1000);
    return () => clearInterval(t);
  }, [isRecording]);

  const loadMessages = useCallback(
    async (silent = false) => {
      if (!silent) setLoading(true);
      try {
        const res = await apiRequest<{
          messages: BantuanPesanItem[];
          peer_online?: boolean;
          peer_typing?: boolean;
        }>(chatGetEndpoint);
        setMessages(res.messages);
        setPeerOnline(Boolean(res.peer_online));
        setPeerTyping(Boolean(res.peer_typing));
        void refreshUnreadCounts();
      } catch (err: any) {
        if (!silent) {
          Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat percakapan.');
        }
      } finally {
        if (!silent) setLoading(false);
      }
    },
    [chatGetEndpoint, refreshUnreadCounts]
  );

  useFocusEffect(
    useCallback(() => {
      void loadMessages(false);
      const timer = setInterval(() => {
        void loadMessages(true);
      }, 2500);
      return () => clearInterval(timer);
    }, [loadMessages])
  );

  const notifyTyping = useCallback(
    (isTyping: boolean) => {
      const now = Date.now();
      if (isTyping && now - lastTypingPingRef.current < 2000) {
        return;
      }
      lastTypingPingRef.current = now;
      void apiRequest(chatTypingEndpoint, {
        method: 'POST',
        body: { is_typing: isTyping },
      }).catch(() => {});
    },
    [chatTypingEndpoint]
  );

  const handleTextChange = (val: string) => {
    setText(val);
    notifyTyping(val.trim().length > 0);
  };

  const handleSendText = async () => {
    const trimmed = text.trim();
    if (!trimmed) return;

    setSending(true);
    try {
      const body: Record<string, any> = { pesan: trimmed };
      if (replyingTo) {
        body.reply_to_id = replyingTo.id;
      }
      const res = await apiRequest<{ data: BantuanPesanItem }>(chatPostEndpoint, {
        method: 'POST',
        body,
      });
      setMessages((prev) => [...prev, res.data]);
      setText('');
      setReplyingTo(null);
      notifyTyping(false);
      scheduleTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 120);
    } catch (err) {
      Alert.alert(
        'Gagal Mengirim',
        err instanceof ApiError ? err.message : 'Pesan gagal terkirim.'
      );
    } finally {
      setSending(false);
    }
  };

  const startRecording = async () => {
    try {
      const perm = await requestRecordingPermissionsAsync();
      if (!perm.granted) {
        Alert.alert(
          'Izin Mikrofon',
          'Izinkan akses mikrofon agar dapat merekam pesan suara.'
        );
        return;
      }
      await setAudioModeAsync({
        allowsRecording: true,
        playsInSilentMode: true,
      });
      await audioRecorder.prepareToRecordAsync();
      audioRecorder.record();
      setRecordSec(0);
      setIsRecording(true);
    } catch (err: any) {
      Alert.alert(
        'Gagal Merekam',
        err?.message || 'Tidak dapat memulai rekaman suara.'
      );
    }
  };

  const cancelRecording = async () => {
    try {
      await audioRecorder.stop();
    } catch {
      // Abaikan jika sudah berhenti
    } finally {
      setIsRecording(false);
      setRecordSec(0);
    }
  };

  const sendVoiceNote = async () => {
    const durasi = Math.max(1, recordSec);
    setSending(true);
    try {
      await audioRecorder.stop();
      const uri = audioRecorder.uri;
      setIsRecording(false);
      setRecordSec(0);

      if (!uri) {
        Alert.alert('Gagal', 'File rekaman suara tidak ditemukan.');
        return;
      }

      const ext = (uri.split('.').pop() || 'm4a').toLowerCase();
      const mimeMap: Record<string, string> = {
        m4a: 'audio/mp4',
        mp4: 'audio/mp4',
        aac: 'audio/aac',
        mp3: 'audio/mpeg',
        wav: 'audio/wav',
        ogg: 'audio/ogg',
        '3gp': 'audio/3gpp',
        '3gpp': 'audio/3gpp',
        amr: 'audio/amr',
        caf: 'audio/x-caf',
        webm: 'audio/webm',
      };

      const form = new FormData();
      form.append('audio', {
        uri,
        name: `vn-${Date.now()}.${ext}`,
        type: mimeMap[ext] ?? 'audio/mp4',
      } as any);
      form.append('audio_durasi', String(durasi));
      if (replyingTo) {
        form.append('reply_to_id', String(replyingTo.id));
      }

      const res = await apiRequest<{ data: BantuanPesanItem }>(chatPostEndpoint, {
        method: 'POST',
        body: form,
      });
      setMessages((prev) => [...prev, res.data]);
      setReplyingTo(null);
      scheduleTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 120);
    } catch (err) {
      Alert.alert(
        'Gagal Mengirim VN',
        err instanceof ApiError ? err.message : 'Rekaman suara gagal dikirim.'
      );
    } finally {
      setSending(false);
    }
  };

  const handleCopyMessage = async (msg: BantuanPesanItem) => {
    setSelectedMsg(null);
    if (!msg.pesan) return;
    await Clipboard.setStringAsync(msg.pesan);
    Alert.alert('Disalin', 'Teks pesan disalin.');
  };

  const handleDeleteMessage = (msg: BantuanPesanItem) => {
    setSelectedMsg(null);
    Alert.alert('Hapus Pesan', 'Yakin ingin menghapus pesan ini?', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              await apiRequest(`/bantuan/${msg.id}`, { method: 'DELETE' });
              setMessages((prev) => prev.filter((m) => m.id !== msg.id));
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Pesan gagal dihapus.'
              );
            }
          })();
        },
      },
    ]);
  };

  const triggerReply = (msg: BantuanPesanItem) => {
    setSelectedMsg(null);
    setReplyingTo(msg);
    scheduleTimeout(() => inputRef.current?.focus(), 80);
  };

  const statusText = peerTyping
    ? 'sedang mengetik...'
    : peerOnline
    ? 'Online'
    : isDirectMode || isAdminReplyMode
    ? targetRole || 'Offline'
    : 'Offline';

  return (
    <View ref={containerRef} style={styles.container} collapsable={false}>
      <KeyboardAvoidingView
        style={[
          styles.container,
          Platform.OS === 'android' && keyboardOffset > 0
            ? { paddingBottom: keyboardOffset }
            : undefined,
        ]}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        keyboardVerticalOffset={0}
      >
        <View
          style={[
            styles.appbar,
            { paddingTop: Math.max(insets.top + 10, 44) },
          ]}
        >
          <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.appbarTitle} numberOfLines={1}>
              {isDirectMode || isAdminReplyMode ? targetName || 'Pesan' : 'Pesan'}
            </Text>
            <View style={styles.statusRow}>
              <View
                style={[
                  styles.statusDot,
                  {
                    backgroundColor: peerTyping
                      ? '#fde047'
                      : peerOnline
                      ? '#4ade80'
                      : 'rgba(255,255,255,0.4)',
                  },
                ]}
              />
              <Text
                style={[
                  styles.appbarSub,
                  peerTyping && { color: '#fde047', fontWeight: '700' },
                ]}
                numberOfLines={1}
              >
                {statusText}
              </Text>
            </View>
          </View>
        </View>

        {loading && messages.length === 0 ? (
          <View style={styles.centerBox}>
            <ActivityIndicator size="large" color={COLORS.hijau800} />
          </View>
        ) : (
          <FlatList
            ref={flatListRef}
            data={messages}
            keyExtractor={(item) => String(item.id)}
            contentContainerStyle={styles.chatContent}
            keyboardShouldPersistTaps="handled"
            onContentSizeChange={() =>
              flatListRef.current?.scrollToEnd({ animated: false })
            }
            ListEmptyComponent={
              <View style={styles.emptyBox}>
                <Text style={styles.emptyTitle}>Mulai Percakapan</Text>
                <Text style={styles.emptyDesc}>
                  Kirim pesan teks atau pesan suara di bawah ini.
                </Text>
              </View>
            }
            ListFooterComponent={peerTyping ? <TypingDotsBubble /> : undefined}
            renderItem={({ item }) => {
              const isMine = isDirectMode
                ? item.sender_id === user?.id
                : isAdminReplyMode
                ? item.is_from_admin
                : !item.is_from_admin;

              return (
                <SwipeableMessageRow onSwipeReply={() => triggerReply(item)}>
                  <View
                    style={[
                      styles.bubbleRow,
                      isMine ? styles.bubbleRowRight : styles.bubbleRowLeft,
                    ]}
                  >
                    <TouchableOpacity
                      activeOpacity={0.9}
                      onLongPress={() => setSelectedMsg(item)}
                      delayLongPress={260}
                      style={[
                        styles.bubble,
                        isMine ? styles.bubbleMine : styles.bubbleOther,
                      ]}
                    >
                      {!isMine ? (
                        <Text style={styles.senderName}>{item.sender_name}</Text>
                      ) : null}

                      {item.reply_to ? (
                        <View
                          style={[
                            styles.replyQuoteBox,
                            isMine
                              ? styles.replyQuoteMine
                              : styles.replyQuoteOther,
                          ]}
                        >
                          <Text
                            style={[
                              styles.replyQuoteName,
                              isMine && { color: COLORS.emas400 },
                            ]}
                            numberOfLines={1}
                          >
                            {item.reply_to.sender_name}
                          </Text>
                          <Text
                            style={[
                              styles.replyQuoteText,
                              isMine && { color: 'rgba(255,255,255,0.85)' },
                            ]}
                            numberOfLines={2}
                          >
                            {item.reply_to.pesan ||
                              (item.reply_to.has_audio ? '🎤 Pesan suara' : '')}
                          </Text>
                        </View>
                      ) : null}

                      {item.audio_url ? (
                        <VoiceNotePlayer
                          uri={item.audio_url}
                          durationSec={item.audio_durasi ?? 0}
                          isMine={isMine}
                        />
                      ) : null}

                      {item.pesan ? (
                        <Text
                          style={[
                            styles.bubbleText,
                            isMine ? styles.bubbleTextMine : styles.bubbleTextOther,
                          ]}
                        >
                          {item.pesan}
                        </Text>
                      ) : null}

                      <View style={styles.bubbleMeta}>
                        <Text
                          style={[
                            styles.bubbleTime,
                            isMine ? styles.bubbleTimeMine : styles.bubbleTimeOther,
                          ]}
                        >
                          {item.jam || item.waktu_formatted}
                        </Text>
                        {isMine ? (
                          item.is_read ? (
                            <CheckCheck size={14} color="#38bdf8" strokeWidth={2.3} />
                          ) : peerOnline ? (
                            <CheckCheck
                              size={14}
                              color="rgba(255,255,255,0.78)"
                              strokeWidth={2}
                            />
                          ) : (
                            <Check
                              size={14}
                              color="rgba(255,255,255,0.78)"
                              strokeWidth={2}
                            />
                          )
                        ) : null}
                      </View>
                    </TouchableOpacity>
                  </View>
                </SwipeableMessageRow>
              );
            }}
          />
        )}

        {/* Pratinjau Balas Pesan */}
        {replyingTo ? (
          <View style={styles.replyBanner}>
            <View style={styles.replyBannerBar} />
            <View style={{ flex: 1 }}>
              <Text style={styles.replyBannerTitle} numberOfLines={1}>
                Membalas {replyingTo.sender_name}
              </Text>
              <Text style={styles.replyBannerSub} numberOfLines={1}>
                {replyingTo.pesan ||
                  (replyingTo.audio_url ? '🎤 Pesan suara' : '')}
              </Text>
            </View>
            <TouchableOpacity
              onPress={() => setReplyingTo(null)}
              style={styles.replyBannerClose}
            >
              <X size={16} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          </View>
        ) : null}

        {/* Composer Teks / Rekaman VN */}
        {isRecording ? (
          <View
            style={[
              styles.composer,
              {
                paddingBottom:
                  keyboardOffset > 0 ? 10 : Math.max(insets.bottom, 10),
              },
            ]}
          >
            <TouchableOpacity
              style={styles.cancelRecBtn}
              onPress={() => void cancelRecording()}
            >
              <Trash2 size={18} color={COLORS.bahaya} />
            </TouchableOpacity>
            <View style={styles.recordingInfo}>
              <View style={styles.recDot} />
              <Text style={styles.recText}>
                Merekam suara  {formatSeconds(recordSec)}
              </Text>
            </View>
            <TouchableOpacity
              style={[styles.sendBtn, sending && styles.sendBtnDisabled]}
              onPress={() => void sendVoiceNote()}
              disabled={sending}
            >
              {sending ? (
                <ActivityIndicator size="small" color={COLORS.putih} />
              ) : (
                <Send size={18} color={COLORS.putih} />
              )}
            </TouchableOpacity>
          </View>
        ) : (
          <View
            style={[
              styles.composer,
              {
                paddingBottom:
                  keyboardOffset > 0 ? 10 : Math.max(insets.bottom, 10),
              },
            ]}
          >
            <TextInput
              ref={inputRef}
              style={styles.input}
              value={text}
              onChangeText={handleTextChange}
              placeholder="Tulis pesan..."
              placeholderTextColor={COLORS.tintaLembut}
              multiline
              onFocus={() =>
                scheduleTimeout(
                  () => flatListRef.current?.scrollToEnd({ animated: true }),
                  120
                )
              }
            />
            {text.trim().length > 0 ? (
              <TouchableOpacity
                style={[styles.sendBtn, sending && styles.sendBtnDisabled]}
                onPress={() => void handleSendText()}
                disabled={sending}
              >
                {sending ? (
                  <ActivityIndicator size="small" color={COLORS.putih} />
                ) : (
                  <Send size={18} color={COLORS.putih} />
                )}
              </TouchableOpacity>
            ) : (
              <TouchableOpacity
                style={styles.sendBtn}
                onPress={() => void startRecording()}
              >
                <Mic size={19} color={COLORS.putih} />
              </TouchableOpacity>
            )}
          </View>
        )}
      </KeyboardAvoidingView>

      {/* Modal Aksi Tekan Pesan (Balas, Salin, Hapus) */}
      <Modal
        visible={Boolean(selectedMsg)}
        transparent
        animationType="fade"
        onRequestClose={() => setSelectedMsg(null)}
      >
        <TouchableOpacity
          style={styles.actionBackdrop}
          activeOpacity={1}
          onPress={() => setSelectedMsg(null)}
        >
          <View style={styles.actionSheet}>
            <View style={styles.actionHandle} />
            {selectedMsg ? (
              <>
                <TouchableOpacity
                  style={styles.actionRow}
                  onPress={() => triggerReply(selectedMsg)}
                >
                  <CornerUpLeft size={18} color={COLORS.hijau800} />
                  <Text style={styles.actionText}>Balas Pesan</Text>
                </TouchableOpacity>

                {selectedMsg.pesan ? (
                  <TouchableOpacity
                    style={styles.actionRow}
                    onPress={() => void handleCopyMessage(selectedMsg)}
                  >
                    <Copy size={18} color={COLORS.hijau800} />
                    <Text style={styles.actionText}>Salin Pesan</Text>
                  </TouchableOpacity>
                ) : null}

                {selectedMsg.sender_id === user?.id ||
                user?.role === 'admin_super' ? (
                  <TouchableOpacity
                    style={styles.actionRow}
                    onPress={() => handleDeleteMessage(selectedMsg)}
                  >
                    <Trash2 size={18} color={COLORS.bahaya} />
                    <Text style={[styles.actionText, { color: COLORS.bahaya }]}>
                      Hapus Pesan
                    </Text>
                  </TouchableOpacity>
                ) : null}
              </>
            ) : null}
          </View>
        </TouchableOpacity>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#edf3ee' },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 14,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 15.5, fontWeight: '800' },
  statusRow: { flexDirection: 'row', alignItems: 'center', gap: 5, marginTop: 2 },
  statusDot: { width: 7, height: 7, borderRadius: 3.5 },
  appbarSub: { color: 'rgba(255,255,255,0.85)', fontSize: 11 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  chatContent: { padding: SPACING.md, gap: 6, flexGrow: 1 },
  emptyBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: SPACING.xl,
  },
  emptyTitle: { fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: {
    fontSize: 12,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginTop: 6,
  },
  swipeWrap: { position: 'relative', justifyContent: 'center' },
  swipeReplyIcon: {
    position: 'absolute',
    left: 6,
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  bubbleRow: { flexDirection: 'row', marginVertical: 2 },
  bubbleRowRight: { justifyContent: 'flex-end' },
  bubbleRowLeft: { justifyContent: 'flex-start' },
  bubble: {
    maxWidth: '82%',
    borderRadius: 16,
    paddingHorizontal: 13,
    paddingVertical: 9,
  },
  bubbleMine: {
    backgroundColor: COLORS.hijau800,
    borderBottomRightRadius: 4,
  },
  bubbleOther: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderBottomLeftRadius: 4,
  },
  typingBubble: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingVertical: 11,
    paddingHorizontal: 14,
  },
  typingDot: {
    width: 7,
    height: 7,
    borderRadius: 3.5,
    backgroundColor: COLORS.tintaLembut,
  },
  senderName: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.hijau800,
    marginBottom: 2,
  },
  replyQuoteBox: {
    borderLeftWidth: 3,
    borderRadius: 8,
    paddingHorizontal: 8,
    paddingVertical: 5,
    marginBottom: 6,
  },
  replyQuoteMine: {
    borderLeftColor: COLORS.emas400,
    backgroundColor: 'rgba(255,255,255,0.12)',
  },
  replyQuoteOther: {
    borderLeftColor: COLORS.hijau800,
    backgroundColor: COLORS.hijau50,
  },
  replyQuoteName: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  replyQuoteText: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  vnWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    minWidth: 185,
    paddingVertical: 2,
  },
  vnPlayBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: 'center',
    justifyContent: 'center',
  },
  vnPlayBtnMine: { backgroundColor: COLORS.putih },
  vnPlayBtnOther: { backgroundColor: COLORS.hijau800 },
  vnTrackWrap: { flex: 1, gap: 4 },
  vnTrackBg: {
    height: 5,
    borderRadius: 3,
    overflow: 'hidden',
  },
  vnTrackFill: {
    height: '100%',
    borderRadius: 3,
  },
  vnDuration: {
    fontSize: 10,
    fontWeight: '700',
  },
  bubbleText: { fontSize: 13, lineHeight: 19 },
  bubbleTextMine: { color: COLORS.putih },
  bubbleTextOther: { color: COLORS.tinta },
  bubbleMeta: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'flex-end',
    gap: 4,
    marginTop: 4,
  },
  bubbleTime: { fontSize: 10 },
  bubbleTimeMine: { color: 'rgba(255,255,255,0.78)' },
  bubbleTimeOther: { color: COLORS.tintaLembut },
  replyBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: COLORS.putih,
    paddingHorizontal: SPACING.md,
    paddingVertical: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  replyBannerBar: {
    width: 3.5,
    height: 32,
    borderRadius: 2,
    backgroundColor: COLORS.hijau800,
  },
  replyBannerTitle: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  replyBannerSub: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  replyBannerClose: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  composer: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    gap: 8,
    backgroundColor: COLORS.putih,
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  input: {
    flex: 1,
    minHeight: 42,
    maxHeight: 110,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 14,
    paddingVertical: 9,
    fontSize: 13,
    color: COLORS.tinta,
  },
  sendBtn: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: COLORS.hijau800,
    alignItems: 'center',
    justifyContent: 'center',
  },
  sendBtnDisabled: { opacity: 0.45 },
  cancelRecBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: COLORS.bahaya100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  recordingInfo: {
    flex: 1,
    height: 42,
    borderRadius: 21,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 14,
    gap: 8,
  },
  recDot: {
    width: 9,
    height: 9,
    borderRadius: 4.5,
    backgroundColor: COLORS.bahaya,
  },
  recText: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  actionBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.4)',
    justifyContent: 'flex-end',
  },
  actionSheet: {
    backgroundColor: COLORS.putih,
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    paddingBottom: 24,
    gap: 4,
  },
  actionHandle: {
    width: 40,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.garis,
    alignSelf: 'center',
    marginBottom: 8,
  },
  actionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingVertical: 13,
    paddingHorizontal: 8,
    borderRadius: RADIUS.md,
  },
  actionText: {
    fontSize: 14,
    fontWeight: '700',
    color: COLORS.tinta,
  },
});
