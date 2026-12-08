import React, { useRef } from 'react';
import {
  BottomTabBarProps,
  createBottomTabNavigator,
} from '@react-navigation/bottom-tabs';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { LinearGradient } from 'expo-linear-gradient';
import { Activity, Calendar, ClipboardList, Home, Settings, Users, Wallet } from 'lucide-react-native';
import {
  Animated,
  Platform,
  Pressable,
  StyleSheet,
  TouchableOpacity,
  useWindowDimensions,
  View,
} from 'react-native';
import { Text } from '../components/Typography';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Path } from 'react-native-svg';
import { useAuth } from '../context/AuthContext';
import { useUpdateBadgeState } from '../hooks/useCekVersiNative';
import { AbsensiKorlapScreen } from '../screens/AbsensiKorlapScreen';
import { AbsensiSholatAdminScreen } from '../screens/AbsensiSholatAdminScreen';
import { AgendaDetailScreen } from '../screens/AgendaDetailScreen';
import { AgendaFormScreen } from '../screens/AgendaFormScreen';
import { AgendaScreen } from '../screens/AgendaScreen';
import { AktivitasScreen } from '../screens/AktivitasScreen';
import { AppLockScreen } from '../screens/AppLockScreen';
import { ArsipDetailScreen } from '../screens/ArsipDetailScreen';
import { ArsipFormScreen } from '../screens/ArsipFormScreen';
import { ArsipListScreen } from '../screens/ArsipListScreen';
import { BackupDatabaseScreen } from '../screens/BackupDatabaseScreen';
import { BantuanAdminThreadsScreen } from '../screens/BantuanAdminThreadsScreen';
import { BantuanChatScreen } from '../screens/BantuanChatScreen';
import { BendaharaDetailScreen } from '../screens/BendaharaDetailScreen';
import { BendaharaFormScreen } from '../screens/BendaharaFormScreen';
import { BendaharaListScreen } from '../screens/BendaharaListScreen';
import { DashboardScreen } from '../screens/DashboardScreen';
import { EditorBerandaScreen } from '../screens/EditorBerandaScreen';
import { Forbidden403Screen } from '../screens/Forbidden403Screen';
import { KeamananScreen } from '../screens/KeamananScreen';
import { KebijakanPrivasiScreen } from '../screens/KebijakanPrivasiScreen';
import { KelolaPenggunaScreen } from '../screens/KelolaPenggunaScreen';
import { LaporanBulananScreen } from '../screens/LaporanBulananScreen';
import { LaporanKeuanganScreen } from '../screens/LaporanKeuanganScreen';
import { LaporanScreen } from '../screens/LaporanScreen';
import { LoginScreen } from '../screens/LoginScreen';
import { NotifikasiScreen } from '../screens/NotifikasiScreen';
import { OnboardingScreen } from '../screens/OnboardingScreen';
import { PengaturanUserScreen } from '../screens/PengaturanUserScreen';
import { PengumumanFormScreen } from '../screens/PengumumanFormScreen';
import { PengumumanListScreen } from '../screens/PengumumanListScreen';
import { PengurusDetailScreen } from '../screens/PengurusDetailScreen';
import { PengurusFormScreen } from '../screens/PengurusFormScreen';
import { PengurusListScreen } from '../screens/PengurusListScreen';
import { PersuratanHomeScreen } from '../screens/PersuratanHomeScreen';
import { ProfilScreen } from '../screens/ProfilScreen';
import { SantriDetailScreen } from '../screens/SantriDetailScreen';
import { SantriFormScreen } from '../screens/SantriFormScreen';
import { SantriKamarScreen } from '../screens/SantriKamarScreen';
import { SantriListScreen } from '../screens/SantriListScreen';
import { SemuaMenuScreen } from '../screens/SemuaMenuScreen';
import { SplashAnimatedScreen } from '../screens/SplashAnimatedScreen';
import { SuratKeluarDetailScreen } from '../screens/SuratKeluarDetailScreen';
import { SuratKeluarFormScreen } from '../screens/SuratKeluarFormScreen';
import { SuratKeluarListScreen } from '../screens/SuratKeluarListScreen';
import { SuratMasukDetailScreen } from '../screens/SuratMasukDetailScreen';
import { SuratMasukFormScreen } from '../screens/SuratMasukFormScreen';
import { SuratMasukListScreen } from '../screens/SuratMasukListScreen';
import { SuratUksScreen } from '../screens/SuratUksScreen';
import { UksKeuanganScreen } from '../screens/UksKeuanganScreen';
import { TentangAppScreen } from '../screens/TentangAppScreen';
import { COLORS } from '../theme/tokens';

const Stack = createNativeStackNavigator();
const Tab = createBottomTabNavigator();

function CustomCurvedTabBar({ state, descriptors, navigation }: BottomTabBarProps) {
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const { unreadBantuan } = useAuth();
  const { hasUpdateAvailable } = useUpdateBadgeState();
  const scaleAnim = useRef(new Animated.Value(1)).current;

  const totalPengaturanBadge = unreadBantuan + (hasUpdateAvailable ? 1 : 0);
  const horizontalInset = 8;
  const barWidth = Math.max(width - horizontalInset * 2, 300);
  const barHeight = 62;
  const cornerRadius = 22;
  const centerX = barWidth / 2;

  // Lekukan kurva halus di tengah bar untuk tombol Data Santri
  const dockPath = [
    `M ${cornerRadius},0`,
    `L ${centerX - 44},0`,
    `C ${centerX - 29},0 ${centerX - 25},26 ${centerX},26`,
    `C ${centerX + 25},26 ${centerX + 29},0 ${centerX + 44},0`,
    `L ${barWidth - cornerRadius},0`,
    `Q ${barWidth},0 ${barWidth},${cornerRadius}`,
    `L ${barWidth},${barHeight - cornerRadius}`,
    `Q ${barWidth},${barHeight} ${barWidth - cornerRadius},${barHeight}`,
    `L ${cornerRadius},${barHeight}`,
    `Q 0,${barHeight} 0,${barHeight - cornerRadius}`,
    `L 0,${cornerRadius}`,
    `Q 0,0 ${cornerRadius},0`,
    'Z',
  ].join(' ');

  const animateCenterPressIn = () => {
    Animated.spring(scaleAnim, {
      toValue: 0.91,
      useNativeDriver: true,
      speed: 28,
      bounciness: 6,
    }).start();
  };

  const animateCenterPressOut = () => {
    Animated.spring(scaleAnim, {
      toValue: 1,
      useNativeDriver: true,
      speed: 22,
      bounciness: 8,
    }).start();
  };

  const renderIcon = (routeName: string, color: string, focused: boolean) => {
    const stroke = focused ? 2.2 : 1.85;
    switch (routeName) {
      case 'Home':
        return <Home size={20} color={color} strokeWidth={stroke} />;
      case 'Aktivitas':
        return <Activity size={20} color={color} strokeWidth={stroke} />;
      case 'Agenda':
        return <Calendar size={20} color={color} strokeWidth={stroke} />;
      case 'UksKeuanganTab':
        return <Wallet size={20} color={color} strokeWidth={stroke} />;
      case 'Pengaturan':
        return <Settings size={20} color={color} strokeWidth={stroke} />;
      default:
        return <Home size={20} color={color} strokeWidth={stroke} />;
    }
  };

  return (
    <View
      style={[
        tabStyles.outerContainer,
        {
          paddingBottom: Math.max(insets.bottom, 6),
          paddingHorizontal: horizontalInset,
        },
      ]}
    >
      <View style={[tabStyles.dockWrapper, { width: barWidth, height: barHeight }]}>
        <Svg width={barWidth} height={barHeight} style={StyleSheet.absoluteFill}>
          <Path
            d={dockPath}
            fill={COLORS.putih}
            stroke={COLORS.garis}
            strokeWidth={1}
          />
        </Svg>

        <View style={tabStyles.tabsRow}>
          {state.routes.map((route, index) => {
            const { options } = descriptors[route.key];
            const label =
              typeof options.tabBarLabel === 'string'
                ? options.tabBarLabel
                : route.name;
            const isFocused = state.index === index;

            const onPress = () => {
              const event = navigation.emit({
                type: 'tabPress',
                target: route.key,
                canPreventDefault: true,
              });
              if (!isFocused && !event.defaultPrevented) {
                navigation.navigate(route.name);
              }
            };

            const onLongPress = () => {
              navigation.emit({
                type: 'tabLongPress',
                target: route.key,
              });
            };

            if (
              route.name === 'DataSantri' ||
              route.name === 'BukuKas' ||
              route.name === 'LaporanTab'
            ) {
              const isBukuKas = route.name === 'BukuKas';
              const isLaporanTab = route.name === 'LaporanTab';
              const centerTitle = isBukuKas
                ? 'Buku Kas'
                : isLaporanTab
                  ? 'Laporan'
                  : 'Data Santri';
              return (
                <View key={route.key} style={tabStyles.centerSlot}>
                  <Pressable
                    onPress={onPress}
                    onLongPress={onLongPress}
                    onPressIn={animateCenterPressIn}
                    onPressOut={animateCenterPressOut}
                    style={tabStyles.centerPressable}
                    accessibilityRole="button"
                    accessibilityState={isFocused ? { selected: true } : {}}
                    accessibilityLabel={centerTitle}
                  >
                    <Animated.View
                      style={[
                        tabStyles.centerButtonOuter,
                        isFocused && tabStyles.centerButtonOuterFocused,
                        { transform: [{ scale: scaleAnim }] },
                      ]}
                    >
                      <LinearGradient
                        colors={
                          isFocused
                            ? [COLORS.hijau700, COLORS.hijau900]
                            : [COLORS.hijau800, COLORS.hijau900]
                        }
                        start={{ x: 0, y: 0 }}
                        end={{ x: 1, y: 1 }}
                        style={tabStyles.centerGradient}
                      >
                        {isBukuKas ? (
                          <Wallet
                            size={22}
                            color={isFocused ? COLORS.emas400 : COLORS.putih}
                            strokeWidth={2.2}
                          />
                        ) : isLaporanTab ? (
                          <ClipboardList
                            size={22}
                            color={isFocused ? COLORS.emas400 : COLORS.putih}
                            strokeWidth={2.2}
                          />
                        ) : (
                          <Users
                            size={23}
                            color={isFocused ? COLORS.emas400 : COLORS.putih}
                            strokeWidth={2.2}
                          />
                        )}
                      </LinearGradient>
                    </Animated.View>
                    <Text
                      style={[
                        tabStyles.centerLabel,
                        isFocused && tabStyles.centerLabelFocused,
                      ]}
                      numberOfLines={1}
                    >
                      {centerTitle}
                    </Text>
                  </Pressable>
                </View>
              );
            }

            const iconColor = isFocused ? COLORS.hijau800 : COLORS.tintaLembut;
            const showBadge =
              route.name === 'Pengaturan' && totalPengaturanBadge > 0;

            return (
              <TouchableOpacity
                key={route.key}
                onPress={onPress}
                onLongPress={onLongPress}
                activeOpacity={0.78}
                style={tabStyles.tabSlot}
                accessibilityRole="button"
                accessibilityState={isFocused ? { selected: true } : {}}
                accessibilityLabel={label}
              >
                <View
                  style={[
                    tabStyles.iconPill,
                    isFocused && tabStyles.iconPillActive,
                  ]}
                >
                  {renderIcon(route.name, iconColor, isFocused)}
                  {showBadge ? (
                    <View style={tabStyles.badgeDot}>
                      <Text style={tabStyles.badgeDotText}>
                        {totalPengaturanBadge > 99 ? '99+' : totalPengaturanBadge}
                      </Text>
                    </View>
                  ) : null}
                </View>
                <Text
                  style={[
                    tabStyles.tabLabel,
                    isFocused && tabStyles.tabLabelActive,
                  ]}
                  numberOfLines={1}
                >
                  {label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>
      </View>
    </View>
  );
}

function MainTabs() {
  const { user } = useAuth();
  const isBendahara = user?.role === 'bendahara';
  const isPetugasUks = user?.role === 'petugas_uks';
  const isKetuaBidang =
    user?.role === 'ketua_1' ||
    user?.role === 'ketua_2' ||
    user?.role === 'ketua_3' ||
    isPetugasUks;

  return (
    <Tab.Navigator
      screenOptions={{
        headerShown: false,
      }}
      tabBar={(props) => <CustomCurvedTabBar {...props} />}
    >
      <Tab.Screen
        name="Home"
        component={DashboardScreen}
        options={{ tabBarLabel: 'Home' }}
      />
      <Tab.Screen
        name="Aktivitas"
        component={AktivitasScreen}
        options={{ tabBarLabel: 'Aktivitas' }}
      />
      <Tab.Screen
        name={isBendahara ? 'BukuKas' : isKetuaBidang ? 'LaporanTab' : 'DataSantri'}
        component={
          isBendahara
            ? BendaharaListScreen
            : isKetuaBidang
              ? LaporanBulananScreen
              : SantriListScreen
        }
        options={{
          tabBarLabel: isBendahara
            ? 'Buku Kas'
            : isKetuaBidang
              ? 'Laporan'
              : 'Data Santri',
        }}
      />
      <Tab.Screen
        name={isPetugasUks ? 'UksKeuanganTab' : 'Agenda'}
        component={isPetugasUks ? UksKeuanganScreen : AgendaScreen}
        options={{ tabBarLabel: isPetugasUks ? 'Kas UKS' : 'Agenda' }}
      />
      <Tab.Screen
        name="Pengaturan"
        component={PengaturanUserScreen}
        options={{ tabBarLabel: 'Pengaturan' }}
      />
    </Tab.Navigator>
  );
}

export function AppNavigator() {
  const { booting, hasSeenOnboarding, user, isLocked } = useAuth();

  if (booting) {
    return <SplashAnimatedScreen />;
  }

  return (
    <View style={{ flex: 1 }}>
      <NavigationContainer>
        <Stack.Navigator screenOptions={{ headerShown: false }}>
          {!hasSeenOnboarding ? (
            <Stack.Screen name="Onboarding" component={OnboardingScreen} />
          ) : !user ? (
            <Stack.Screen name="Login" component={LoginScreen} />
          ) : (
            <>
              <Stack.Screen name="Main" component={MainTabs} />
              <Stack.Screen name="Aktivitas" component={AktivitasScreen} />
              <Stack.Screen name="Persuratan" component={PersuratanHomeScreen} />
              <Stack.Screen name="SemuaMenu" component={SemuaMenuScreen} />
              <Stack.Screen name="Notifikasi" component={NotifikasiScreen} />
              <Stack.Screen name="Profil" component={ProfilScreen} />
              <Stack.Screen name="Keamanan" component={KeamananScreen} />
              <Stack.Screen name="KebijakanPrivasi" component={KebijakanPrivasiScreen} />
              <Stack.Screen name="TentangApp" component={TentangAppScreen} />
              <Stack.Screen name="BantuanChat" component={BantuanChatScreen} />
              <Stack.Screen
                name="BantuanAdminThreads"
                component={BantuanAdminThreadsScreen}
              />
              <Stack.Screen name="KelolaPengguna" component={KelolaPenggunaScreen} />
              <Stack.Screen name="LaporanBulanan" component={LaporanBulananScreen} />
              <Stack.Screen name="BackupDatabase" component={BackupDatabaseScreen} />
              <Stack.Screen name="Forbidden403" component={Forbidden403Screen} />
              <Stack.Screen name="SantriList" component={SantriListScreen} />
              <Stack.Screen name="SantriKamar" component={SantriKamarScreen} />
              <Stack.Screen name="SantriDetail" component={SantriDetailScreen} />
              <Stack.Screen name="SantriForm" component={SantriFormScreen} />
              <Stack.Screen name="PengurusList" component={PengurusListScreen} />
              <Stack.Screen name="PengurusDetail" component={PengurusDetailScreen} />
              <Stack.Screen name="PengurusForm" component={PengurusFormScreen} />
              <Stack.Screen name="SuratMasukList" component={SuratMasukListScreen} />
              <Stack.Screen name="SuratMasukDetail" component={SuratMasukDetailScreen} />
              <Stack.Screen name="SuratMasukForm" component={SuratMasukFormScreen} />
              <Stack.Screen name="SuratKeluarList" component={SuratKeluarListScreen} />
              <Stack.Screen name="SuratKeluarDetail" component={SuratKeluarDetailScreen} />
              <Stack.Screen name="SuratKeluarForm" component={SuratKeluarFormScreen} />
              <Stack.Screen name="SuratUks" component={SuratUksScreen} />
              <Stack.Screen name="UksKeuangan" component={UksKeuanganScreen} />
              <Stack.Screen name="AgendaDetail" component={AgendaDetailScreen} />
              <Stack.Screen name="AgendaForm" component={AgendaFormScreen} />
              <Stack.Screen name="ArsipList" component={ArsipListScreen} />
              <Stack.Screen name="ArsipDetail" component={ArsipDetailScreen} />
              <Stack.Screen name="ArsipForm" component={ArsipFormScreen} />
              <Stack.Screen name="BendaharaList" component={BendaharaListScreen} />
              <Stack.Screen name="BendaharaForm" component={BendaharaFormScreen} />
              <Stack.Screen name="BendaharaDetail" component={BendaharaDetailScreen} />
              <Stack.Screen name="LaporanKeuangan" component={LaporanKeuanganScreen} />
              <Stack.Screen name="AbsensiSholatAdmin" component={AbsensiSholatAdminScreen} />
              <Stack.Screen name="AbsensiKorlap" component={AbsensiKorlapScreen} />
              <Stack.Screen name="PengumumanList" component={PengumumanListScreen} />
              <Stack.Screen name="PengumumanForm" component={PengumumanFormScreen} />
              <Stack.Screen name="EditorBeranda" component={EditorBerandaScreen} />
              <Stack.Screen name="Laporan" component={LaporanScreen} />
            </>
          )}
        </Stack.Navigator>
      </NavigationContainer>
      {hasSeenOnboarding && user && isLocked ? (
        <View style={StyleSheet.absoluteFill}>
          <AppLockScreen />
        </View>
      ) : null}
    </View>
  );
}

const tabStyles = StyleSheet.create({
  outerContainer: {
    backgroundColor: COLORS.hijau50,
    paddingTop: 8,
    overflow: 'visible',
    alignItems: 'center',
  },
  dockWrapper: {
    position: 'relative',
    ...Platform.select({
      ios: {
        shadowColor: '#0f3d21',
        shadowOffset: { width: 0, height: 6 },
        shadowOpacity: 0.1,
        shadowRadius: 12,
      },
      android: {
        elevation: 8,
      },
    }),
  },
  tabsRow: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 6,
  },
  tabSlot: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    height: '100%',
    gap: 2,
  },
  iconPill: {
    width: 44,
    height: 30,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
  },
  iconPillActive: {
    backgroundColor: COLORS.hijau100,
  },
  tabLabel: {
    fontSize: 10.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  tabLabelActive: {
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  badgeDot: {
    position: 'absolute',
    top: -3,
    right: 2,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    paddingHorizontal: 3,
    backgroundColor: COLORS.emas400,
    borderWidth: 1.5,
    borderColor: COLORS.putih,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgeDotText: {
    fontSize: 9,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  centerSlot: {
    width: 74,
    alignItems: 'center',
    justifyContent: 'flex-end',
    height: '100%',
    paddingBottom: 5,
  },
  centerPressable: {
    alignItems: 'center',
    justifyContent: 'flex-end',
  },
  centerButtonOuter: {
    width: 48,
    height: 48,
    borderRadius: 24,
    marginTop: -20,
    padding: 2,
    backgroundColor: COLORS.putih,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    ...Platform.select({
      ios: {
        shadowColor: '#0f3d21',
        shadowOffset: { width: 0, height: 5 },
        shadowOpacity: 0.22,
        shadowRadius: 8,
      },
      android: {
        elevation: 7,
      },
    }),
  },
  centerButtonOuterFocused: {
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.emas100,
  },
  centerGradient: {
    flex: 1,
    borderRadius: 24,
    alignItems: 'center',
    justifyContent: 'center',
  },
  centerLabel: {
    marginTop: 4,
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  centerLabelFocused: {
    color: COLORS.hijau900,
  },
});
