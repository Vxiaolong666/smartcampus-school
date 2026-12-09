<template>
  <UserAuthLayout>
    <ele-text type="heading" style="font-size: 24px; margin-bottom: 6px">
      用户登录
    </ele-text>
    <div
      style="
        font-size: 13px;
        color: var(--el-text-color-secondary);
        margin-bottom: 22px;
      "
    >
      登录后可查看成绩、课表、电费等学业信息
    </div>
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      size="large"
      @keyup.enter="submit"
      @submit.prevent=""
    >
      <el-form-item prop="username">
        <el-input
          v-model="form.username"
          clearable
          placeholder="用户名"
          :prefix-icon="UserOutlined"
        />
      </el-form-item>
      <el-form-item prop="password">
        <el-input
          v-model="form.password"
          :type="passwordVisible ? 'text' : 'password'"
          placeholder="密码"
          :prefix-icon="LockOutlined"
        >
          <template #suffix>
            <span
              style="display: inline-flex; align-items: center; cursor: pointer"
              @click="passwordVisible = !passwordVisible"
            >
              <component :is="passwordVisible ? 'IconElHide' : 'IconElView'" />
            </span>
          </template>
        </el-input>
      </el-form-item>
      <el-form-item prop="captcha">
        <div class="login-captcha-group">
          <el-input
            v-model="form.captcha"
            clearable
            placeholder="验证码"
            :prefix-icon="ProtectOutlined"
          />
          <div class="login-captcha" @click="refreshCaptcha">
            <img :src="captchaUrl" alt="验证码" />
          </div>
        </div>
      </el-form-item>
      <el-form-item>
        <el-checkbox v-model="form.remember">记住密码</el-checkbox>
        <el-link
          type="primary"
          underline="never"
          style="margin-left: auto"
          @click="router.push('/user/forgot')"
        >
          忘记密码
        </el-link>
      </el-form-item>
      <el-form-item>
        <el-button
          size="large"
          type="primary"
          :loading="loading"
          style="width: 100%"
          @click="submit"
        >
          登录
        </el-button>
      </el-form-item>
    </el-form>
    <div class="auth-links">
      <span>
        还没有账号？
        <router-link to="/user/register">立即注册</router-link>
      </span>
      <router-link to="/login" class="admin-entry">管理员登录 →</router-link>
    </div>
  </UserAuthLayout>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import { useRouter } from 'vue-router';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    UserOutlined,
    LockOutlined,
    ProtectOutlined
  } from '@/components/icons';
  import UserAuthLayout from '@/views/campus/user/components/UserAuthLayout.vue';
  import { legacyCall, unwrap } from '@/api/campus/http';
  import { setToken } from '@/utils/token-util';
  import { useUserStore } from '@/store/modules/user';

  const router = useRouter();
  const userStore = useUserStore();
  const formRef = ref<FormInstance | null>(null);
  const loading = ref(false);
  const passwordVisible = ref(false);

  const form = reactive({
    username: '',
    password: '',
    captcha: '',
    remember: true
  });

  const rules: FormRules = {
    username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
    password: [{ required: true, message: '请输入密码', trigger: 'blur' }],
    captcha: [{ required: true, message: '请输入验证码', trigger: 'blur' }]
  };

  const captchaUrl = ref('/php/server-submit/captcha.php');

  function refreshCaptcha() {
    captchaUrl.value = `/php/server-submit/captcha.php?t=${Date.now()}`;
  }

  async function submit() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    loading.value = true;
    try {
      await unwrap(
        legacyCall('user', 'login', {
          data: {
            username: form.username,
            password: form.password,
            captcha: form.captcha
          }
        })
      );
      EleMessage.success({ message: '登录成功', plain: true });
      // 与管理员登录共用前端标记位，服务端按 Session 中的 userId 返回用户菜单
      setToken('user-session', form.remember);
      userStore.clearData();
      router.replace('/user/home');
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      form.captcha = '';
      refreshCaptcha();
    } finally {
      loading.value = false;
    }
  }
</script>

<style lang="scss" scoped>
  .auth-links {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    color: var(--el-text-color-secondary);

    a {
      color: var(--el-color-primary);
      text-decoration: none;
    }

    .admin-entry {
      color: var(--el-text-color-secondary);

      &:hover {
        color: var(--el-color-primary);
      }
    }
  }
</style>
